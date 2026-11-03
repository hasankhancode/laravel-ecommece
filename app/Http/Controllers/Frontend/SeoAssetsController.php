<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class SeoAssetsController extends Controller
{
    /**
     * A single sitemap stays under Google's 50k URL cap; above this the index takes
     * over and products are split into chunks of this size.
     */
    private const int PRODUCTS_PER_SITEMAP = 10000;

    /**
     * One sitemap for small shops: home, the catalog, departments, products and the
     * written policy pages. Products carry their photos as image entries.
     */
    public function sitemap(): Response
    {
        $productCount = $this->productCount();

        if ($productCount > self::PRODUCTS_PER_SITEMAP) {
            return $this->sitemapIndex($productCount);
        }

        $lastModified = $this->lastModified();

        return $this->xml(
            view('frontend.sitemap', [
                'products' => $this->products(),
                'categories' => $this->categoriesWithProducts(),
                'pages' => $this->writtenPages(),
                'lastModified' => $lastModified,
            ]),
            $lastModified,
            'sitemap.'.$productCount,
        );
    }

    /**
     * The index that replaces the single file once the shop outgrows it.
     */
    public function sitemapIndex(int $productCount): Response
    {
        $lastModified = $this->lastModified();

        return $this->xml(
            view('frontend.sitemap-index', [
                'chunks' => (int) ceil($productCount / self::PRODUCTS_PER_SITEMAP),
                'lastModified' => $lastModified,
            ]),
            $lastModified,
            'sitemap-index.'.$productCount,
        );
    }

    /**
     * Home, the catalog, departments and written pages, without products.
     */
    public function pagesSitemap(): Response
    {
        $lastModified = $this->lastModified();

        return $this->xml(
            view('frontend.sitemap-pages', [
                'categories' => $this->categoriesWithProducts(),
                'pages' => $this->writtenPages(),
                'lastModified' => $lastModified,
            ]),
            $lastModified,
            'sitemap-pages',
        );
    }

    /**
     * One product chunk. The index points here once the catalog is large.
     */
    public function productSitemap(int $page): Response
    {
        $count = $this->productCount();
        $chunks = max(1, (int) ceil($count / self::PRODUCTS_PER_SITEMAP));

        abort_if($page < 1 || $page > $chunks, 404);

        $products = Product::query()
            ->with('images')
            ->where('published', true)
            ->latest('updated_at')
            ->forPage($page, self::PRODUCTS_PER_SITEMAP)
            ->get();

        $lastModified = $this->lastModified();

        return $this->xml(
            view('frontend.sitemap-products', [
                'products' => $products,
                'lastModified' => $lastModified,
            ]),
            $lastModified,
            'sitemap-products.'.$page.'.'.$count,
        );
    }

    /**
     * Robots is served by the app, not a static file, so the sitemap URL is absolute and
     * private surfaces stay out of the crawl.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /account',
            'Disallow: /checkout',
            'Disallow: /cart',
            'Disallow: /track-order',
            'Disallow: /order/',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        $response = response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');

        return $this->cache($response, 'robots');
    }

    /**
     * A small, human-readable map for AI crawlers that ask for one. Google documents
     * that it ignores this file, so it is a convenience, not a ranking lever.
     */
    public function llms(): Response
    {
        $settings = Setting::current();
        $shop = $settings->shopName();
        $lines = [
            '# '.$shop,
            '> '.($settings->site_description ?: __('Everyday essentials from :shop.', ['shop' => $shop])),
            '',
            '## Shop',
            '- [Home]('.route('home').')',
            '- [All products]('.route('frontend.search').')',
        ];

        foreach ($this->categoriesWithProducts() as $category) {
            $lines[] = '- ['.$category->name.']('.route('frontend.category', ['category' => $category->slug]).')';
        }

        $lines[] = '';
        $lines[] = '## Products';

        foreach ($this->products()->take(10) as $product) {
            $lines[] = '- ['.$product->name.']('.route('frontend.product', $product).') — ৳'.number_format((float) $product->price, fmod((float) $product->price, 1.0) === 0.0 ? 0 : 2);
        }

        $lines[] = '';
        $lines[] = '## Shopping';
        $lines[] = '- Currency: BDT (Bangladeshi taka).';
        $lines[] = '- Delivery: 1-3 working days in Dhaka and nearby areas.';
        $lines[] = '- Payment: cash on delivery.';
        $lines[] = '- Delivery charge is shown before the order is confirmed.';
        $lines[] = '- [Return policy]('.route('frontend.page', 'return-policy').')';

        $lines[] = '';
        $lines[] = '## Information';

        foreach ($this->writtenPages() as $page) {
            $lines[] = '- ['.$page->title.']('.route('frontend.page', $page->slug).')';
        }

        if ($settings->contact_phone || $settings->contact_email) {
            $lines[] = '';
            $lines[] = '## Contact';
            if ($settings->contact_phone) {
                $lines[] = '- Phone: '.$settings->contact_phone;
            }
            if ($settings->contact_email) {
                $lines[] = '- Email: '.$settings->contact_email;
            }
        }

        $response = response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');

        return $this->cache($response, 'llms');
    }

    private function productCount(): int
    {
        return Product::query()->where('published', true)->count();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    private function products(): Collection
    {
        return Product::query()
            ->with('images')
            ->where('published', true)
            ->latest('updated_at')
            ->get();
    }

    /**
     * Only departments that carry a published product, in their own branch. One query
     * for products and one for the tree, instead of an EXISTS query per department.
     *
     * @return Collection<int, Category>
     */
    private function categoriesWithProducts(): Collection
    {
        $categories = Category::query()
            ->where('status', Category::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        $byId = $categories->keyBy('id');
        $carries = [];
        $publishedCategoryIds = Product::query()
            ->where('published', true)
            ->distinct()
            ->pluck('category_id')
            ->filter()
            ->all();

        foreach ($publishedCategoryIds as $categoryId) {
            $node = $byId->get((int) $categoryId);

            while ($node !== null) {
                $carries[$node->id] = true;
                $node = $byId->get($node->parent_id);
            }
        }

        return $categories
            ->filter(fn (Category $category): bool => isset($carries[$category->id]))
            ->values();
    }

    /**
     * @return Collection<int, Page>
     */
    private function writtenPages(): Collection
    {
        return Page::query()->get()->filter(fn (Page $page): bool => $page->hasContent());
    }

    private function lastModified(): ?Carbon
    {
        $dates = collect([
            Product::query()->where('published', true)->max('updated_at'),
            Category::query()->max('updated_at'),
            Page::query()->max('updated_at'),
        ])->filter();

        return $dates->isEmpty() ? null : Carbon::parse($dates->max());
    }

    private function xml(View $view, ?Carbon $lastModified, string $etagSource): Response
    {
        $response = response($view->render())
            ->header('Content-Type', 'application/xml; charset=UTF-8');

        if ($lastModified !== null) {
            $response->setLastModified($lastModified);
        }

        $response->setEtag(md5($etagSource.($lastModified?->timestamp ?? '')));

        return $this->cache($response);
    }

    private function cache(Response $response, string $etagSource = ''): Response
    {
        $response->headers->set('Cache-Control', 'public, max-age=3600');
        $response->setEtag(md5($etagSource.$response->getContent()));

        if ($response->isNotModified(request())) {
            $response->setNotModified();
        }

        return $response;
    }
}
