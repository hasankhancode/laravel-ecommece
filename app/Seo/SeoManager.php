<?php

namespace App\Seo;

use App\Models\Category;
use App\Models\DeliveryArea;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use DateTimeInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Page metadata and structured data for the storefront.
 *
 * One class owns titles, descriptions, canonicals, social cards and JSON-LD so a page
 * cannot ship a canonical that disagrees with its schema, or a description that repeats
 * its title.
 */
final class SeoManager
{
    private const int DESCRIPTION_LIMIT = 152;

    private const int TITLE_LIMIT = 60;

    public function home(): array
    {
        $settings = Setting::current();
        $shop = $settings->shopName();
        $description = $settings->meta_description
            ?: $settings->site_description
            ?: __('Everyday essentials from :shop.', ['shop' => $shop]);

        return [
            'title' => Str::limit($settings->meta_title ?: $shop, self::TITLE_LIMIT, ''),
            'description' => Str::limit(strip_tags($description), self::DESCRIPTION_LIMIT),
            'canonical' => route('home'),
            'robots' => 'index,follow',
            'image' => $settings->logoUrl(),
            'type' => 'website',
            'schemas' => [
                $this->organizationSchema(),
                $this->websiteSchema(),
                $this->pageSchema('WebPage', $shop, route('home'), $description, $settings->created_at, $settings->updated_at),
            ],
            'published_at' => $settings->created_at?->toAtomString(),
            'modified_at' => $settings->updated_at?->toAtomString(),
        ];
    }

    public function product(Product $product): array
    {
        $shop = Setting::current()->shopName();
        $descriptionText = $this->plainText($product->description);
        $shortDescription = $this->plainText($product->short_description);
        $description = $descriptionText !== '' ? $descriptionText : $shortDescription;
        $inStock = $product->in_stock
            && ($product->variants->isEmpty() || $product->variants->contains(fn ($variant): bool => $variant->in_stock));

        $schemas = [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'image' => $product->images->map(fn ($image): string => $image->url())->values()->all(),
                'description' => Str::limit($description, 500),
                'sku' => $product->sku,
                'category' => $product->category?->name,
                'brand' => ['@type' => 'Brand', 'name' => $shop],
                'url' => route('frontend.product', $product),
                'dateModified' => $product->updated_at?->toAtomString(),
                'offers' => $this->productOffers($product, $inStock, $shop),
            ], fn ($value): bool => $value !== null && $value !== '' && $value !== []),
            $this->breadcrumbs($this->productBreadcrumbs($product)),
            $this->pageSchema(
                'WebPage',
                $product->name,
                route('frontend.product', $product),
                $description,
                $product->created_at,
                $product->updated_at,
            ),
        ];

        return [
            'title' => $this->title($product->name, $shop),
            'description' => $description === ''
                ? null
                : $this->metaText($description),
            'canonical' => route('frontend.product', $product),
            'robots' => 'index,follow',
            'image' => $product->images->first()?->url(),
            'type' => 'product',
            'schemas' => $schemas,
            'published_at' => $product->created_at?->toAtomString(),
            'modified_at' => $product->updated_at?->toAtomString(),
        ];
    }

    /**
     * The readable text of an editor body: tags gone, entities decoded, whitespace
     * collapsed to single spaces.
     */
    private function plainText(?string $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', (string) $text) ?? '';

        return trim($text);
    }

    /**
     * A meta description taken from the body: the last complete sentence that fits, or
     * the last complete word when the first sentence is already too long.
     */
    private function metaText(string $text): string
    {
        if (mb_strlen($text) <= self::DESCRIPTION_LIMIT) {
            return $text;
        }

        $slice = mb_substr($text, 0, self::DESCRIPTION_LIMIT);
        $sentenceEnd = 0;

        foreach (['.', '!', '?', '।'] as $mark) {
            $position = mb_strrpos($slice, $mark);

            if ($position !== false) {
                $sentenceEnd = max($sentenceEnd, $position + 1);
            }
        }

        if ($sentenceEnd >= 80) {
            return trim(mb_substr($slice, 0, $sentenceEnd));
        }

        $space = mb_strrpos($slice, ' ');

        return trim($space !== false && $space >= 80 ? mb_substr($slice, 0, $space) : $slice);
    }

    public function listing(
        ?Category $category,
        string $query,
        LengthAwarePaginator $products,
        bool $filtered,
    ): array {
        $shop = Setting::current()->shopName();
        $name = match (true) {
            $query !== '' => __('Search results'),
            $category !== null => $category->name,
            default => __('All products'),
        };

        $canonical = $query === ''
            ? $this->listingCanonical($category, $products)
            : route('frontend.search');

        $description = match (true) {
            $query !== '' => __('Products matching “:query” at :shop.', ['query' => $query, 'shop' => $shop]),
            $category !== null => $this->listingCategoryDescription($category, $products, $shop),
            default => __('Browse every product at :shop.', ['shop' => $shop]),
        };

        $breadcrumbs = $this->listingBreadcrumbs($category);

        return [
            'title' => $this->title($name, $shop),
            'description' => Str::limit($description, self::DESCRIPTION_LIMIT),
            'canonical' => $canonical,
            'robots' => $category === null || $query !== '' || $filtered || $products->total() === 0
                ? 'noindex,follow'
                : 'index,follow',
            'image' => Setting::current()->logoUrl(),
            'type' => 'website',
            'schemas' => [
                $this->breadcrumbs($breadcrumbs),
                array_filter([
                    '@context' => 'https://schema.org',
                    '@type' => 'ItemList',
                    'name' => $name,
                    'numberOfItems' => $products->total(),
                    'itemListElement' => $products->getCollection()
                        ->values()
                        ->map(fn (Product $product, int $index): array => [
                            '@type' => 'ListItem',
                            'position' => $index + 1,
                            'url' => route('frontend.product', $product),
                            'name' => $product->name,
                        ])
                        ->all(),
                ]),
                $this->pageSchema(
                    'CollectionPage',
                    $name,
                    $canonical,
                    $description,
                    $category?->created_at,
                    $category?->updated_at,
                ),
            ],
            'published_at' => $category?->created_at?->toAtomString(),
            'modified_at' => $category?->updated_at?->toAtomString(),
        ];
    }

    public function page(Page $page): array
    {
        $shop = Setting::current()->shopName();
        $description = $page->hasContent()
            ? Str::limit(trim(strip_tags((string) $page->content)), self::DESCRIPTION_LIMIT)
            : __(':title at :shop.', ['title' => $page->title, 'shop' => $shop]);

        return [
            'title' => $this->title($page->title, $shop),
            'description' => $description,
            'canonical' => route('frontend.page', $page->slug),
            'robots' => $page->hasContent() ? 'index,follow' : 'noindex,follow',
            'image' => Setting::current()->logoUrl(),
            'type' => 'website',
            'schemas' => [
                $this->pageSchema(
                    'WebPage',
                    $page->title,
                    route('frontend.page', $page->slug),
                    $description,
                    $page->created_at,
                    $page->updated_at,
                ),
                $this->breadcrumbs([
                    ['name' => __('Home'), 'url' => route('home')],
                    ['name' => $page->title, 'url' => route('frontend.page', $page->slug)],
                ]),
            ],
            'published_at' => $page->created_at?->toAtomString(),
            'modified_at' => $page->updated_at?->toAtomString(),
        ];
    }

    /**
     * A safe fallback for pages that do not describe themselves.
     */
    public function fallback(?string $title, ?string $description): array
    {
        $settings = Setting::current();

        return [
            'title' => $title === null ? $settings->shopName() : $this->title($title, $settings->shopName()),
            'description' => $description === null ? null : Str::limit(strip_tags($description), self::DESCRIPTION_LIMIT),
            'canonical' => url()->current(),
            'robots' => 'noindex,follow',
            'image' => $settings->logoUrl(),
            'type' => 'website',
            'schemas' => [],
        ];
    }

    public function share(array $seo): void
    {
        view()->share('seo', $seo);
    }

    private function title(string $primary, string $shop): string
    {
        $suffix = ' | '.$shop;
        $room = max(12, self::TITLE_LIMIT - mb_strlen($suffix));

        return Str::limit($primary, $room, '').$suffix;
    }

    /**
     * A department description that names a few real products, so every category does
     * not carry the same sentence with a swapped noun.
     */
    /**
     * A variant product is a range, not one price. Google reads AggregateOffer as a
     * range; a plain Offer would advertise a price the shopper may never see.
     */
    private function productOffers(Product $product, bool $inStock, string $shop): array
    {
        $availability = $inStock
            ? 'https://schema.org/InStock'
            : 'https://schema.org/OutOfStock';
        $prices = $product->variants
            ->map(fn ($variant): float => (float) $variant->sellingPrice())
            ->push((float) $product->price)
            ->filter(fn (float $price): bool => $price > 0);

        $shippingCharge = $product->free_delivery
            ? 0.0
            : (float) (DeliveryArea::query()->where('status', DeliveryArea::STATUS_ACTIVE)->min('charge') ?? 0);

        $offer = $product->variants->isEmpty()
            ? [
                '@type' => 'Offer',
                'price' => number_format((float) $product->price, 2, '.', ''),
            ]
            : [
                '@type' => 'AggregateOffer',
                'lowPrice' => number_format((float) $prices->min(), 2, '.', ''),
                'highPrice' => number_format((float) $prices->max(), 2, '.', ''),
                'offerCount' => $product->variants->count(),
            ];

        return array_filter([
            ...$offer,
            'url' => route('frontend.product', $product),
            'priceCurrency' => 'BDT',
            'priceValidUntil' => now()->addYear()->toDateString(),
            'itemCondition' => 'https://schema.org/NewCondition',
            'availability' => $availability,
            'shippingDetails' => [
                '@type' => 'OfferShippingDetails',
                'shippingRate' => [
                    '@type' => 'MonetaryAmount',
                    'value' => number_format($shippingCharge, 2, '.', ''),
                    'currency' => 'BDT',
                ],
                'shippingDestination' => [
                    '@type' => 'DefinedRegion',
                    'addressCountry' => 'BD',
                ],
                'deliveryTime' => [
                    '@type' => 'ShippingDeliveryTime',
                    'handlingTime' => [
                        '@type' => 'QuantitativeValue',
                        'minValue' => 0,
                        'maxValue' => 1,
                        'unitCode' => 'DAY',
                    ],
                    'transitTime' => [
                        '@type' => 'QuantitativeValue',
                        'minValue' => 1,
                        'maxValue' => 3,
                        'unitCode' => 'DAY',
                    ],
                ],
            ],
            'hasMerchantReturnPolicy' => [
                '@type' => 'MerchantReturnPolicy',
                'applicableCountry' => 'BD',
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays' => 3,
                'merchantReturnLink' => route('frontend.page', 'return-policy'),
            ],
            'seller' => [
                '@type' => 'Organization',
                'name' => $shop,
            ],
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    private function listingCategoryDescription(Category $category, LengthAwarePaginator $products, string $shop): string
    {
        $names = $products->getCollection()
            ->take(3)
            ->pluck('name')
            ->filter()
            ->values();

        $examples = $names->count() > 1
            ? $names->slice(0, -1)->implode(', ').' '.__('and').' '.$names->last()
            : (string) $names->first();

        if ($examples === '') {
            return __('Browse :category at :shop.', ['category' => $category->name, 'shop' => $shop]);
        }

        return __('Shop :category at :shop. :count products, including :examples.', [
            'category' => $category->name,
            'shop' => $shop,
            'count' => $products->total(),
            'examples' => $examples,
        ]);
    }

    private function listingCanonical(?Category $category, LengthAwarePaginator $products): string
    {
        $params = [];

        if ($products->currentPage() > 1) {
            $params['page'] = $products->currentPage();
        }

        return $category === null
            ? route('frontend.search', $params)
            : $this->categoryUrl($category, $params);
    }

    /**
     * The canonical address of a department.
     *
     * @param  array<string, mixed>  $params
     */
    private function categoryUrl(Category $category, array $params = []): string
    {
        return route('frontend.category', ['category' => $category->slug, ...$params]);
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function listingBreadcrumbs(?Category $category): array
    {
        $items = [['name' => __('Home'), 'url' => route('home')]];

        if ($category !== null) {
            foreach ($this->categoryTrail($category) as $node) {
                $items[] = ['name' => $node->name, 'url' => $this->categoryUrl($node)];
            }
        } else {
            $items[] = ['name' => __('Products'), 'url' => route('frontend.search')];
        }

        return $items;
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function productBreadcrumbs(Product $product): array
    {
        $items = [['name' => __('Home'), 'url' => route('home')]];

        if ($product->category !== null) {
            foreach ($this->categoryTrail($product->category) as $node) {
                $items[] = ['name' => $node->name, 'url' => $this->categoryUrl($node)];
            }
        }

        $items[] = ['name' => $product->name, 'url' => route('frontend.product', $product)];

        return $items;
    }

    /**
     * The category and its ancestors, root first.
     *
     * @return list<Category>
     */
    private function categoryTrail(Category $category): array
    {
        $trail = [$category];
        $node = $category->parent;

        while ($node !== null) {
            array_unshift($trail, $node);
            $node = $node->parent;
        }

        return $trail;
    }

    /**
     * @param  list<array{name: string, url: string}>  $items
     */
    private function breadcrumbs(array $items): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ], $items, array_keys($items)),
        ];
    }

    /**
     * A page entity with the author, publisher and dates search and answer engines ask
     * for. The Product, ItemList and Breadcrumb blocks stay separate and specific.
     */
    private function pageSchema(
        string $type,
        string $name,
        string $url,
        ?string $description,
        ?DateTimeInterface $published,
        ?DateTimeInterface $modified,
    ): array {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => $type,
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $name,
            'headline' => $name,
            'description' => $description,
            'datePublished' => $published?->format(DATE_ATOM),
            'dateModified' => $modified?->format(DATE_ATOM),
            'author' => $this->organizationRef(),
            'publisher' => $this->organizationRef(),
            'isPartOf' => ['@type' => 'WebSite', 'url' => route('home')],
        ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationRef(): array
    {
        $settings = Setting::current();

        return array_filter([
            '@type' => 'Organization',
            'name' => $settings->shopName(),
            'url' => route('home'),
            'logo' => $settings->logoUrl(),
            'sameAs' => array_values($settings->socialLinks()) ?: null,
        ], fn ($value): bool => $value !== null && $value !== '' && $value !== []);
    }

    private function organizationSchema(): array
    {
        $settings = Setting::current();
        $home = route('home');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'OnlineStore',
            '@id' => $home.'#store',
            'name' => $settings->shopName(),
            'url' => $home,
            'logo' => $settings->logoUrl(),
            'description' => $settings->site_description,
            'telephone' => $settings->contact_phone,
            'email' => $settings->contact_email,
            'sameAs' => array_values($settings->socialLinks()) ?: null,
            'contactPoint' => filled($settings->contact_phone) || filled($settings->contact_email)
                ? array_filter([
                    '@type' => 'ContactPoint',
                    'telephone' => $settings->contact_phone,
                    'email' => $settings->contact_email,
                    'contactType' => 'customer service',
                    'areaServed' => 'BD',
                    'availableLanguage' => ['English', 'Bengali'],
                ])
                : null,
            'address' => filled($settings->business_address)
                ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->business_address]
                : null,
        ], fn ($value): bool => $value !== null && $value !== '');
    }

    private function websiteSchema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => route('home').'#website',
            'name' => Setting::current()->shopName(),
            'url' => route('home'),
            'publisher' => ['@id' => route('home').'#store'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('frontend.search').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}
