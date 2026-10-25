<?php

namespace App\Http\Controllers\Frontend;

use App\Frontend\StoreCache;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Seo\SeoManager;
use App\Tracking\TrackingManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SearchController extends Controller
{
    /**
     * Sorting the listing offers. The key is what the URL carries.
     */
    private const array SORTS = [
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    /**
     * The catalog, narrowed by a search, a category shelf, a price range and a sort.
     *
     * An empty query is the whole shop rather than a refusal: the header's field is also
     * the way to browse it.
     */
    public function __invoke(Request $request, TrackingManager $tracking, ?Category $category = null): View|RedirectResponse
    {
        if ($category === null && $request->filled('category')) {
            $legacy = $this->categoryFrom($request);

            return redirect()->to(
                route('frontend.category', ['category' => $legacy->slug, ...$request->except('category')]),
                301,
            );
        }

        $query = trim((string) $request->query('q', ''));
        $query = mb_substr($query, 0, 120);

        $branchIds = $category === null ? [] : $this->categoryTree($category);

        $filterCategories = $this->filterCategories($category);
        $allowedSlugs = $filterCategories
            ->flatMap(function (Category $node): array {
                $slugs = [$node->slug];

                foreach ($node->children as $child) {
                    $slugs[] = $child->slug;

                    foreach ($child->children as $leaf) {
                        $slugs[] = $leaf->slug;
                    }
                }

                return $slugs;
            })
            ->unique()
            ->values()
            ->all();

        $selectedSlugs = collect((array) $request->query('categories', []))
            ->filter(fn ($slug): bool => is_string($slug) && in_array($slug, $allowedSlugs, true))
            ->unique()
            ->values();

        $selectedIds = $selectedSlugs->isEmpty()
            ? []
            : Category::query()
                ->with('children.children')
                ->whereIn('slug', $selectedSlugs)
                ->get()
                ->flatMap(fn (Category $chosen): array => $this->categoryTree($chosen))
                ->unique()
                ->values()
                ->all();

        [$boundMin, $boundMax] = $this->priceBounds($branchIds);

        $minPrice = $this->priceInput($request, 'min_price', $boundMin, $boundMax);
        $maxPrice = $this->priceInput($request, 'max_price', $boundMin, $boundMax);

        if ($minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $sort = array_key_exists((string) $request->query('sort', 'newest'), self::SORTS)
            ? (string) $request->query('sort', 'newest')
            : 'newest';

        $listing = Product::query()
            ->with('images')
            ->withCount('variants')
            ->where('published', true)
            ->when($selectedIds !== [], fn (Builder $builder) => $builder->whereIn('category_id', $selectedIds))
            ->when($selectedIds === [] && $branchIds !== [], fn (Builder $builder) => $builder->whereIn('category_id', $branchIds))
            ->when($query !== '', function (Builder $builder) use ($query): void {
                $term = '%'.$query.'%';

                $builder->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('keywords', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('short_description', 'like', $term);
                });
            })
            ->whereBetween('price', [$minPrice, $maxPrice]);

        match ($sort) {
            'price_asc' => $listing->orderBy('price'),
            'price_desc' => $listing->orderByDesc('price'),
            'name' => $listing->orderBy('name'),
            default => $listing->latest('id'),
        };

        $page = max(1, $request->integer('page', 1));

        $cacheable = $query === ''
            && $selectedSlugs->isEmpty()
            && ! $request->filled('sort')
            && ! $request->filled('min_price')
            && ! $request->filled('max_price')
            && $page === 1;

        $products = $cacheable
            ? StoreCache::remember(
                'listing.'.($category?->getKey() ?? 'all').'.1',
                now()->addMinutes(5),
                fn () => $listing->paginate(24)->withQueryString(),
            )
            : $listing->paginate(24)->withQueryString();

        abort_if($products->currentPage() > $products->lastPage(), 404);

        $heading = match (true) {
            $query !== '' => $query,
            $category !== null => $category->name,
            default => null,
        };

        if ($query !== '') {
            view()->share('trackingEvents', [$tracking->search($query, $products->total())->toBrowser()]);
        }

        $filtered = $query !== ''
            || $selectedSlugs->isNotEmpty()
            || $request->filled('sort')
            || $request->filled('min_price')
            || $request->filled('max_price');

        app(SeoManager::class)->share(app(SeoManager::class)->listing($category, $query, $products, $filtered));

        return view('frontend.search', [
            'query' => $query,
            'category' => $category,
            'heading' => $heading,
            'products' => $products,
            'filterCategories' => $filterCategories,
            'selectedSlugs' => $selectedSlugs->all(),
            'sort' => $sort,
            'sorts' => self::SORTS,
            'boundMin' => $boundMin,
            'boundMax' => $boundMax,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
        ]);
    }

    /**
     * The category the shelf asked for, or null when the address names none.
     */
    private function categoryFrom(Request $request): ?Category
    {
        $slug = trim((string) $request->query('category', ''));

        if ($slug === '') {
            return null;
        }

        return Category::query()
            ->with('children.children')
            ->where('slug', $slug)
            ->where('status', Category::STATUS_ACTIVE)
            ->firstOr(fn () => abort(404));
    }

    /**
     * The categories a filter list offers: the children and grandchildren of the page's
     * category, or the top-level tree when browsing the whole catalog.
     *
     * @return Collection<int, Category>
     */
    private function filterCategories(?Category $category): Collection
    {
        if ($category !== null) {
            return $category->children()
                ->with('children')
                ->where('status', Category::STATUS_ACTIVE)
                ->orderBy('name')
                ->get();
        }

        return Category::query()
            ->whereNull('parent_id')
            ->where('status', Category::STATUS_ACTIVE)
            ->with([
                'children' => fn ($query) => $query
                    ->where('status', Category::STATUS_ACTIVE)
                    ->orderBy('name'),
                'children.children' => fn ($query) => $query
                    ->where('status', Category::STATUS_ACTIVE)
                    ->orderBy('name'),
            ])
            ->orderBy('name')
            ->get();
    }

    /**
     * A category holds everything under it, so picking the parent never hides its children's
     * products.
     *
     * @return list<int>
     */
    private function categoryTree(Category $category): array
    {
        $ids = [(int) $category->getKey()];

        foreach ($category->children as $child) {
            if (! $child->isActive()) {
                continue;
            }

            $ids[] = (int) $child->getKey();

            foreach ($child->children as $leaf) {
                if ($leaf->isActive()) {
                    $ids[] = (int) $leaf->getKey();
                }
            }
        }

        return $ids;
    }

    /**
     * The real price floor and ceiling in the current shelf, used by the range control.
     *
     * @param  list<int>  $branchIds
     * @return array{0: float, 1: float}
     */
    private function priceBounds(array $branchIds): array
    {
        $query = Product::query()
            ->where('published', true)
            ->when($branchIds !== [], fn (Builder $builder) => $builder->whereIn('category_id', $branchIds));

        $min = (float) (clone $query)->min('price');
        $max = (float) (clone $query)->max('price');

        if ($max <= $min) {
            $max = $min + 1;
        }

        return [floor($min / 100) * 100, ceil($max / 100) * 100];
    }

    private function priceInput(Request $request, string $key, float $min, float $max): float
    {
        $value = $request->query($key);

        if (! is_numeric($value)) {
            return $key === 'min_price' ? $min : $max;
        }

        return min(max((float) $value, $min), $max);
    }
}
