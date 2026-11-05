<?php

namespace App\Http\Controllers\Frontend;

use App\Frontend\StoreCache;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Slider;
use App\Seo\SeoManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
    /**
     * Departments arrive two at a time: the first pair ships with the page, the rest
     * follow as the visitor scrolls.
     */
    private const int SECTIONS_PER_PAGE = 2;

    /**
     * A department shelf never holds more than this many products.
     */
    private const int SECTION_PRODUCTS = 10;

    /**
     * The shop's front door: the featured run when the shop has one, the categories it
     * keeps, its top picks, and one shelf per department that holds a published product.
     */
    public function __invoke(): View
    {
        $data = StoreCache::remember('home.page.1', now()->addMinutes(5), function (): array {
            $settings = Setting::current();
            $products = $this->topPicks();
            $topPickIds = $products->pluck('id');

            $sections = $this->sectionQuery()->paginate(self::SECTIONS_PER_PAGE);
            $this->loadSectionProducts($sections->getCollection(), $topPickIds);

            return [
                'settings' => $settings,
                'sliders' => Slider::query()
                    ->where('status', Slider::STATUS_ACTIVE)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->limit(8)
                    ->get(),
                'categories' => $this->featuredCategories(),
                'products' => $products,
                'sections' => $sections,
            ];
        });

        app(SeoManager::class)->share(app(SeoManager::class)->home());

        return view('frontend.home', $data);
    }

    /**
     * The next departments in the same order, rendered with the same shelf partial the
     * first page uses. The home feed asks for one page after another as it scrolls.
     */
    public function sections(Request $request): JsonResponse
    {
        $topPickIds = $this->topPicks()->pluck('id');

        $sections = $this->sectionQuery()
            ->paginate(self::SECTIONS_PER_PAGE, ['*'], 'page', max(2, $request->integer('page', 2)));

        $this->loadSectionProducts($sections->getCollection(), $topPickIds);

        return response()->json([
            'html' => $sections->getCollection()
                ->map(fn (Category $section): string => view('frontend._category-section', ['section' => $section])->render())
                ->implode(''),
            'has_more' => $sections->hasMorePages(),
            'next_page' => $sections->hasMorePages() ? $sections->currentPage() + 1 : null,
        ]);
    }

    /**
     * The featured category rail: active departments with the most published stock
     * in their whole branch come first, so the rail leads with the fullest shelves.
     *
     * @return EloquentCollection<int, Category>
     */
    private function featuredCategories(): EloquentCollection
    {
        $categories = Category::query()
            ->where('status', Category::STATUS_ACTIVE)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();

        if ($categories->isEmpty()) {
            return $categories;
        }

        $counts = Product::query()
            ->where('published', true)
            ->whereNotNull('category_id')
            ->selectRaw('category_id, count(*) as aggregate')
            ->groupBy('category_id')
            ->pluck('aggregate', 'category_id');

        $parents = Category::query()->pluck('parent_id', 'id');
        $totals = [];

        // One pass over the catalogue rolls every product's count up its branch.
        foreach ($counts as $categoryId => $count) {
            $node = (int) $categoryId;

            while ($node !== 0) {
                $totals[$node] = ($totals[$node] ?? 0) + (int) $count;
                $parent = $parents[$node] ?? null;
                $node = $parent === null ? 0 : (int) $parent;
            }
        }

        return $categories
            ->sort(function (Category $left, Category $right) use ($totals): int {
                $leftCount = $totals[$left->getKey()] ?? 0;
                $rightCount = $totals[$right->getKey()] ?? 0;

                return $rightCount <=> $leftCount ?: strcmp($left->name, $right->name);
            })
            ->values();
    }

    /**
     * The ten products the top picks shelf shows. Department shelves skip them when
     * they have other products, so a piece does not appear twice on one page.
     *
     * @return EloquentCollection<int, Product>
     */
    private function topPicks(): EloquentCollection
    {
        $sales = $this->salesCounts();

        return Product::query()
            ->with(['images', 'category'])
            ->withCount('variants')
            ->where('published', true)
            ->get()
            ->sort(function (Product $left, Product $right) use ($sales): int {
                return ($sales[$right->getKey()] ?? 0) <=> ($sales[$left->getKey()] ?? 0)
                    ?: ((int) $right->in_stock <=> (int) $left->in_stock)
                    ?: ($right->getKey() <=> $left->getKey());
            })
            ->take(10)
            ->values();
    }

    /**
     * How many units of each product have actually been sold, leaving out orders that
     * were cancelled or returned.
     *
     * @return Collection<int, int>
     */
    private function salesCounts(): Collection
    {
        return OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('orders.status', [Order::STATUS_CANCELLED, Order::STATUS_RETURNED])
            ->whereNotNull('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as sold')
            ->groupBy('order_items.product_id')
            ->pluck('sold', 'product_id')
            ->map(fn (mixed $sold): int => (int) $sold);
    }

    /**
     * Top-level departments that hold any published product. Sub categories and sub
     * sub categories belong to a department page, not to the home shelves.
     *
     * @return Builder<Category>
     */
    private function sectionQuery(): Builder
    {
        $published = fn (Builder $query): Builder => $query->where('published', true);

        return Category::query()
            ->where('status', Category::STATUS_ACTIVE)
            ->whereNull('parent_id')
            ->where(fn (Builder $query) => $query
                ->whereHas('products', $published)
                ->orWhereHas('children.products', $published)
                ->orWhereHas('children.children.products', $published))
            ->orderBy('name');
    }

    /**
     * Fill each department with its first ten products, ready for the shelf partial.
     * A shelf skips the top picks when it can; when those are the only products the
     * department has, it shows them anyway so the department never disappears.
     *
     * @param  EloquentCollection<int, Category>  $sections
     * @param  Collection<int, int>  $topPickIds
     */
    private function loadSectionProducts(Collection $sections, Collection $topPickIds): void
    {
        $sales = $this->salesCounts();

        $sections->each(function (Category $section) use ($topPickIds, $sales): void {
            $categoryIds = [$section->getKey(), ...$section->descendantIds()];

            $products = Product::query()
                ->with('images')
                ->withCount('variants')
                ->whereIn('category_id', $categoryIds)
                ->where('published', true)
                ->get()
                ->sort(function (Product $left, Product $right) use ($sales): int {
                    return ($sales[$right->getKey()] ?? 0) <=> ($sales[$left->getKey()] ?? 0)
                        ?: ((int) $right->in_stock <=> (int) $left->in_stock)
                        ?: ($right->getKey() <=> $left->getKey());
                })
                ->values();

            $fresh = $products->whereNotIn('id', $topPickIds)->take(self::SECTION_PRODUCTS);

            if ($fresh->count() < self::SECTION_PRODUCTS) {
                $fresh = $fresh
                    ->concat($products->whereIn('id', $topPickIds))
                    ->take(self::SECTION_PRODUCTS)
                    ->values();
            }

            $section->setRelation('products', $fresh);
            $section->setRelation('subtree', $this->productCategories($section));
        });
    }

    /**
     * The active descendants of a department that hold at least one published product,
     * so the home shelf can offer its sub and sub sub categories under the title.
     *
     * @return EloquentCollection<int, Category>
     */
    private function productCategories(Category $section): EloquentCollection
    {
        $ids = $section->descendantIds();

        if ($ids === []) {
            return new EloquentCollection;
        }

        return Category::query()
            ->whereIn('id', $ids)
            ->where('status', Category::STATUS_ACTIVE)
            ->whereHas('products', fn (Builder $query) => $query->where('published', true))
            ->orderBy('name')
            ->get();
    }
}
