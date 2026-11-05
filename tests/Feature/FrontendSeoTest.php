<?php

namespace Tests\Feature;

use App\Http\Middleware\CanonicalRequests;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class FrontendSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_carries_canonical_social_and_store_schema(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'site_description' => 'Everyday things, chosen carefully.',
            'contact_phone' => '01992222098',
            'contact_email' => 'contact@rupshika.com',
            'business_address' => 'Mirpur, Dhaka',
            'meta_keywords' => 'fashion, accessories',
            'meta_author' => 'RupShika',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta name="robots" content="index,follow,max-image-preview:large', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('name="twitter:card"', false)
            ->assertDontSee('name="keywords"', false)
            ->assertSee('"@type":"OnlineStore"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"WebPage"', false)
            ->assertSee('"author"', false)
            ->assertSee('"datePublished"', false)
            ->assertSee('property="article:published_time"', false)
            ->assertSee('"@type":"SearchAction"', false);
    }

    public function test_social_profiles_reach_the_footer_and_the_store_schema(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'social_facebook' => 'https://facebook.com/rupshika',
            'social_instagram' => 'https://instagram.com/rupshika',
            'social_youtube' => 'https://youtube.com/@rupshika',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://facebook.com/rupshika', false)
            ->assertSee('https://instagram.com/rupshika', false)
            ->assertSee('https://youtube.com/@rupshika', false)
            ->assertSee('"sameAs":["https://facebook.com/rupshika","https://instagram.com/rupshika","https://youtube.com/@rupshika"]', false);
    }

    public function test_a_product_page_has_product_offer_and_breadcrumb_schema(): void
    {
        $category = Category::factory()->create(['name' => 'Gadgets', 'status' => Category::STATUS_ACTIVE]);
        $product = Product::factory()->create([
            'name' => 'Wireless Headphones Pro',
            'slug' => 'wireless-headphones-pro',
            'sku' => 'WHP-001',
            'short_description' => 'Over ear headphones with noise cancelling.',
            'description' => '<p>Long description with <strong>bold</strong> copy for the headphones.</p>',
            'category_id' => $category->id,
            'original_price' => 2500,
            'in_stock' => true,
        ]);

        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'products/headphones.webp']);

        $response = $this->get(route('frontend.product', $product));

        $response->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('frontend.product', $product).'">', false)
            ->assertSee('<meta name="description" content="Long description with bold copy for the headphones.">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"Offer"', false)
            ->assertSee('"priceCurrency":"BDT"', false)
            ->assertSee('https://schema.org/InStock', false)
            ->assertSee('"priceValidUntil"', false)
            ->assertSee('"shippingDetails"', false)
            ->assertSee('"merchantReturnDays":3', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('"@type":"WebPage"', false)
            ->assertSee('"author"', false)
            ->assertSee('"datePublished"', false)
            ->assertSee('WHP-001')
            ->assertSee('srcset=', false);
    }

    public function test_a_category_page_is_indexable_but_filters_and_search_are_not(): void
    {
        $category = Category::factory()->create(['name' => 'Gadgets', 'status' => Category::STATUS_ACTIVE]);
        Product::factory()->create(['name' => 'Wireless Mouse', 'category_id' => $category->id]);

        $this->get(route('frontend.category', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow,max-image-preview:large', false)
            ->assertSee('"@type":"CollectionPage"', false)
            ->assertSee('"author"', false)
            ->assertSee('<link rel="canonical" href="'.route('frontend.category', ['category' => $category->slug]).'">', false);

        $this->get(route('frontend.search', ['category' => $category->slug]))
            ->assertStatus(301)
            ->assertRedirect(route('frontend.category', ['category' => $category->slug]));

        $this->get(route('frontend.category', ['category' => $category->slug, 'sort' => 'price_asc']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);

        $this->get(route('frontend.search', ['q' => 'mouse']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);

        $this->get(route('frontend.search'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);

        $empty = Category::factory()->create(['name' => 'Empty Shelf', 'status' => Category::STATUS_ACTIVE]);

        $this->get(route('frontend.category', ['category' => $empty->slug]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);
    }

    public function test_private_pages_are_noindex(): void
    {
        $customer = Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
        ]);

        $this->get(route('frontend.track-order'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);

        $this->get(route('frontend.account.login'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.account.dashboard'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,nofollow">', false);
    }

    public function test_an_unwritten_policy_page_is_noindex_and_a_written_one_is_indexable(): void
    {
        $page = Page::query()->create([
            'slug' => 'return-policy',
            'title' => 'Return Policy',
        ]);

        $this->get(route('frontend.page', $page->slug))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false);

        $page->update(['content' => '<p>Returns are accepted within seven days.</p>']);

        $this->get(route('frontend.page', $page->slug))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow,max-image-preview:large', false)
            ->assertSee('"@type":"WebPage"', false);
    }

    public function test_a_variant_product_advertises_an_aggregate_offer(): void
    {
        $product = Product::factory()->create([
            'slug' => 'variant-product',
            'original_price' => 2200,
            'in_stock' => true,
        ]);
        ProductVariant::factory()->priced(2500)->create(['product_id' => $product->id]);
        ProductVariant::factory()->priced(2700)->create(['product_id' => $product->id]);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('"@type":"AggregateOffer"', false)
            ->assertSee('"lowPrice":"2200.00"', false)
            ->assertSee('"highPrice":"2700.00"', false)
            ->assertSee('"offerCount":2', false);
    }

    public function test_an_unknown_category_and_a_page_past_the_last_one_are_not_found(): void
    {
        Product::factory()->create(['name' => 'Wireless Mouse']);

        $this->get(route('frontend.category', ['category' => 'does-not-exist']))
            ->assertNotFound();

        $this->get(route('frontend.search', ['page' => 999]))
            ->assertNotFound();
    }

    public function test_public_responses_carry_the_baseline_security_headers(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $response = $this->get(route('home'));
        $this->assertStringContainsString(
            "default-src 'self'",
            (string) $response->headers->get('Content-Security-Policy'),
        );
        $this->assertStringContainsString(
            "object-src 'none'",
            (string) $response->headers->get('Content-Security-Policy'),
        );
        $this->assertStringContainsString(
            'https://fonts.googleapis.com',
            (string) $response->headers->get('Content-Security-Policy'),
        );
        $this->assertStringContainsString(
            'https://fonts.gstatic.com',
            (string) $response->headers->get('Content-Security-Policy'),
        );
    }

    public function test_security_txt_lists_a_contact_and_canonical_url(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'contact_email' => 'security@rupshika.com',
        ]);

        $this->get(route('security.txt'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Contact: mailto:security@rupshika.com')
            ->assertSee('Canonical: '.route('security.txt'))
            ->assertSee('Expires: ');
    }

    public function test_llms_txt_lists_the_catalog_and_contact_details(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'contact_phone' => '01992222098',
            'contact_email' => 'contact@rupshika.com',
        ]);

        $this->get(route('llms'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# RupShika')
            ->assertSee(route('home'))
            ->assertSee('01992222098');
    }

    public function test_the_sitemap_lists_live_urls_and_skips_drafts(): void
    {
        $category = Category::factory()->create([
            'name' => 'Gadgets',
            'slug' => 'gadgets',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::factory()->create([
            'name' => 'Wireless Mouse',
            'slug' => 'wireless-mouse',
            'category_id' => $category->id,
        ]);
        $draft = Product::factory()->draft()->create(['slug' => 'hidden-draft']);
        ProductImage::factory()->create(['product_id' => $product->id, 'path' => 'products/wireless-mouse.webp']);
        Page::query()->create([
            'slug' => 'about-us',
            'title' => 'About Us',
            'content' => '<p>Our story.</p>',
        ]);

        $response = $this->get(route('sitemap'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('frontend.product', $product), false)
            ->assertSee(route('frontend.category', ['category' => $category->slug]), false)
            ->assertSee(route('frontend.page', 'about-us'), false)
            ->assertDontSee(route('frontend.product', $draft), false)
            ->assertDontSee(route('frontend.search'), false)
            ->assertSee('<image:loc>', false);

        $this->get(route('sitemap.pages'))
            ->assertOk()
            ->assertSee(route('home'), false)
            ->assertDontSee(route('frontend.search'), false)
            ->assertDontSee(route('frontend.product', $product), false);

        $this->get(route('sitemap.products', ['page' => 1]))
            ->assertOk()
            ->assertSee(route('frontend.product', $product), false);

        $this->get(route('sitemap.products', ['page' => 2]))
            ->assertNotFound();
    }

    public function test_the_public_entry_directory_is_not_a_second_site(): void
    {
        $request = Request::create(
            'http://localhost:8000/public/search',
            'GET',
            [],
            [],
            [],
            [
                'SCRIPT_NAME' => '/public/index.php',
                'SCRIPT_FILENAME' => public_path('index.php'),
                'PHP_SELF' => '/public/index.php',
            ],
        );

        $this->expectException(NotFoundHttpException::class);

        app(CanonicalRequests::class)
            ->handle($request, fn () => response('ok'));
    }

    public function test_a_trailing_slash_is_redirected_to_the_canonical_path(): void
    {
        $request = Request::create('http://localhost:8000/search/');
        $response = app(CanonicalRequests::class)
            ->handle($request, fn () => response('ok'));

        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(route('frontend.search'), $response->headers->get('Location'));
    }

    public function test_robots_points_to_the_sitemap_and_closes_private_surfaces(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /checkout')
            ->assertSee('Disallow: /account')
            ->assertSee('Sitemap: '.route('sitemap'));
    }
}
