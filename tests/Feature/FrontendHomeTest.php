<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Slider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_shop_name_and_its_colours_are_taken_from_settings(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'site_description' => 'Everyday things, chosen carefully.',
            'primary_color' => '#0e6b63',
            'secondary_color' => '#3d4644',
            'contact_phone' => '01992222098',
            'whatsapp_number' => '01992222098',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('RupShika');
        $response->assertSee('Everyday things, chosen carefully.');
        $response->assertSee('--store-accent: #0e6b63', false);
        $response->assertSee('--store-secondary: #3d4644', false);
    }

    public function test_the_header_offers_a_live_phone_and_whatsapp_link(): void
    {
        Setting::query()->create([
            'site_name' => 'RupShika',
            'contact_phone' => '01992222098',
            'whatsapp_number' => '01992222098',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('href="tel:01992222098"', false);
        $response->assertSee('https://wa.me/01992222098', false);
    }

    /**
     * The three pages the shop has not built yet are present but inert: a menu row that
     * is not a link, so the storefront never ships a dead one.
     */
    public function test_pages_that_are_not_built_are_present_but_inert(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Track order');
        $response->assertSee('Delivery info');
        $response->assertSee('Wishlists');
        $response->assertSee(route('frontend.track-order'), false);
        $response->assertSee(route('frontend.page', 'delivery-policy'), false);
    }

    public function test_the_bag_starts_empty_and_the_drawer_is_on_the_page(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('id="cart-drawer"', false);
        $response->assertSee('No items in your cart!');
        $response->assertSee('data-cart-count', false);
    }

    public function test_the_payment_strip_is_shown_when_the_asset_exists(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('images/payments/pay-with-600.png');
    }

    public function test_only_published_products_reach_the_window(): void
    {
        Product::factory()->create(['name' => 'Visible Kettle']);
        Product::factory()->draft()->create(['name' => 'Hidden Kettle']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Visible Kettle')
            ->assertDontSee('Hidden Kettle');
    }

    public function test_search_matches_a_name_and_ignores_unpublished_rows(): void
    {
        Product::factory()->create(['name' => 'Brass Kettle']);
        Product::factory()->draft()->create(['name' => 'Brass Pan']);

        $this->get(route('frontend.search', ['q' => 'brass']))
            ->assertOk()
            ->assertSee('Brass Kettle')
            ->assertDontSee('Brass Pan');
    }

    public function test_an_empty_search_shows_the_whole_catalog(): void
    {
        Product::factory()->create(['name' => 'Copper Cup']);

        $this->get(route('frontend.search'))
            ->assertOk()
            ->assertSee('The catalog')
            ->assertSee('Copper Cup');
    }

    public function test_a_published_slide_opens_the_home_page(): void
    {
        Setting::query()->create(['site_name' => 'RupShika']);

        Slider::factory()->create([
            'image_path' => 'sliders/opening.webp',
            'position' => 1,
            'status' => Slider::STATUS_ACTIVE,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('sliders/opening.webp')
            ->assertSee('aria-roledescription="carousel"', false);
    }

    public function test_a_held_back_slide_stays_out_of_the_run(): void
    {
        Setting::query()->create(['site_name' => 'RupShika']);

        Slider::factory()->inactive()->create([
            'image_path' => 'sliders/held-back.webp',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('sliders/held-back.webp')
            ->assertSee('RupShika');
    }

    public function test_the_category_tiles_link_to_the_filtered_catalog(): void
    {
        Category::factory()->create([
            'name' => 'Pantry',
            'slug' => 'pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Featured Categories')
            ->assertSee(route('frontend.category', ['category' => 'pantry']), false);
    }

    public function test_the_category_rail_leads_with_the_department_that_holds_the_most_stock(): void
    {
        $alpha = Category::factory()->create([
            'name' => 'Alpha Shelf',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $zulu = Category::factory()->create([
            'name' => 'Zulu Shelf',
            'status' => Category::STATUS_ACTIVE,
        ]);

        Product::factory()->create(['name' => 'Alpha Item', 'category_id' => $alpha->id]);

        foreach (range(1, 3) as $index) {
            Product::factory()->create([
                'name' => 'Zulu Item '.$index,
                'category_id' => $zulu->id,
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Zulu Shelf', 'Alpha Shelf']);
    }

    /**
     * A department shelf fills its ten places, even when the top picks already hold
     * most of the department's products.
     */
    public function test_a_department_shelf_fills_ten_products_when_top_picks_overlap(): void
    {
        $category = Category::factory()->create([
            'name' => 'Pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 12) as $index) {
            Product::factory()->create([
                'name' => 'Pantry Item '.$index,
                'category_id' => $category->id,
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pantry Item 1')
            ->assertSee('Pantry Item 10')
            ->assertSee('View all Pantry');
    }

    public function test_top_selling_products_are_ordered_by_units_sold(): void
    {
        $slow = Product::factory()->create(['name' => 'Slow Seller']);
        $fast = Product::factory()->create(['name' => 'Fast Seller']);

        OrderItem::factory()->forProduct($slow)->create(['quantity' => 1]);
        OrderItem::factory()->forProduct($fast)->create(['quantity' => 7]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Fast Seller', 'Slow Seller']);
    }

    public function test_an_out_of_stock_product_says_so_on_its_card(): void
    {
        Product::factory()->create([
            'name' => 'Brass Kettle',
            'in_stock' => false,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Brass Kettle')
            ->assertSee('Out of stock')
            ->assertSee('Sold out');
    }

    public function test_a_category_page_gathers_the_products_of_its_whole_branch(): void
    {
        $parent = Category::factory()->create(['name' => 'Kitchen', 'status' => Category::STATUS_ACTIVE]);
        $child = Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);
        $elsewhere = Category::factory()->create(['name' => 'Garden', 'status' => Category::STATUS_ACTIVE]);

        Product::factory()->create(['name' => 'Brass Kettle', 'category_id' => $child->id]);
        Product::factory()->create(['name' => 'Watering Can', 'category_id' => $elsewhere->id]);

        // The bag's own suggestions also name products, so the count is what proves the
        // branch filter: only the kettle sits under this category.
        $this->get(route('frontend.category', ['category' => $parent->slug]))
            ->assertOk()
            ->assertSee('Brass Kettle')
            ->assertSee('1 product', false);
    }

    public function test_the_footer_lists_information_and_quick_links(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('Information')
            ->assertSee('Quick Links')
            ->assertSee('Delivery Policy')
            ->assertSee('Privacy Policy')
            ->assertSee('Return Policy')
            ->assertSee('About Us')
            ->assertSee('Track Order')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('href="'.route('frontend.search').'"', false)
            ->assertSee(route('frontend.page', 'delivery-policy'), false)
            ->assertSee(route('frontend.page', 'about-us'), false)
            ->assertSee(route('frontend.track-order'), false);
    }

    public function test_the_mobile_bar_offers_home_menu_cart_search_and_account(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Mobile navigation')
            ->assertSee('data-nav-open', false)
            ->assertSee('data-cart-open', false)
            ->assertSee(route('frontend.search'), false);
    }

    public function test_a_price_range_narrows_the_catalog_listing(): void
    {
        Product::factory()->create(['name' => 'Cheap Cup', 'original_price' => 300]);
        Product::factory()->create(['name' => 'Dear Cup', 'original_price' => 1500]);

        $this->get(route('frontend.search', ['min_price' => 1000, 'max_price' => 2000]))
            ->assertOk()
            ->assertSee('Dear Cup')
            ->assertDontSee('Cheap Cup');
    }

    public function test_the_listing_sorts_by_price(): void
    {
        Product::factory()->create(['name' => 'Alpha Cup', 'original_price' => 900]);
        Product::factory()->create(['name' => 'Zulu Cup', 'original_price' => 100]);

        $this->get(route('frontend.search', ['sort' => 'price_asc']))
            ->assertOk()
            ->assertSeeInOrder(['Zulu Cup', 'Alpha Cup']);
    }

    public function test_the_category_page_offers_its_subcategories_as_filters(): void
    {
        $parent = Category::factory()->create([
            'name' => 'Kitchen',
            'status' => Category::STATUS_ACTIVE,
        ]);
        Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);

        $this->get(route('frontend.category', ['category' => $parent->slug]))
            ->assertOk()
            ->assertSee('Filter by category')
            ->assertSee('Kettles');
    }

    public function test_a_chosen_subcategory_keeps_its_own_subtree(): void
    {
        $parent = Category::factory()->create(['name' => 'Kitchen', 'status' => Category::STATUS_ACTIVE]);
        $child = Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);
        $leaf = Category::factory()->create([
            'name' => 'Electric Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $child->id,
        ]);

        Product::factory()->create(['name' => 'Direct Pan', 'category_id' => $parent->id]);
        Product::factory()->create(['name' => 'Leaf Kettle', 'category_id' => $leaf->id]);

        $this->get(route('frontend.category', [
            'category' => $parent->slug,
            'categories' => [$child->slug],
        ]))
            ->assertOk()
            ->assertSee('Leaf Kettle')
            ->assertDontSee('Direct Pan');
    }

    public function test_a_sub_sub_category_selection_survives_the_filter_round_trip(): void
    {
        $parent = Category::factory()->create(['name' => 'Kitchen', 'status' => Category::STATUS_ACTIVE]);
        $child = Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);
        $leaf = Category::factory()->create([
            'name' => 'Electric Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $child->id,
        ]);

        $this->get(route('frontend.category', [
            'category' => $parent->slug,
            'categories' => [$leaf->slug],
        ]))
            ->assertOk()
            ->assertSeeInOrder(['value="'.$leaf->slug.'"', 'checked'], false);
    }

    public function test_a_written_policy_page_opens_from_its_slug(): void
    {
        $page = Page::query()->create([
            'slug' => 'delivery-policy',
            'title' => 'Delivery Policy',
            'content' => '<p>Orders reach Dhaka in two days.</p>',
        ]);

        $this->get(route('frontend.page', $page->slug))
            ->assertOk()
            ->assertSee('Delivery Policy')
            ->assertSee('Orders reach Dhaka in two days.');
    }

    public function test_the_four_policy_pages_open_before_anyone_writes_them(): void
    {
        foreach (array_keys(Page::PAGES) as $slug) {
            $this->get(route('frontend.page', $slug))
                ->assertOk()
                ->assertSee('This page is being prepared.');
        }
    }

    public function test_a_slug_that_is_not_one_of_the_pages_is_not_found(): void
    {
        $this->get('/not-a-page')->assertNotFound();
    }

    public function test_a_department_stays_visible_when_all_its_products_are_top_picks(): void
    {
        $category = Category::factory()->create([
            'name' => 'Pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);

        Product::factory()->create([
            'name' => 'Only Jar',
            'category_id' => $category->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('View all Pantry')
            ->assertSee('Only Jar');
    }

    public function test_a_parent_shelf_gathers_products_from_its_subcategories(): void
    {
        $parent = Category::factory()->create([
            'name' => 'Kitchen',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $child = Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);

        Product::factory()->create([
            'name' => 'Brass Kettle',
            'category_id' => $child->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('View all Kitchen')
            ->assertDontSee('View all Kettles');
    }

    public function test_a_parent_shelf_offers_its_sub_and_sub_sub_categories(): void
    {
        $parent = Category::factory()->create([
            'name' => 'Kitchen',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $child = Category::factory()->create([
            'name' => 'Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $parent->id,
        ]);
        $leaf = Category::factory()->create([
            'name' => 'Electric Kettles',
            'status' => Category::STATUS_ACTIVE,
            'parent_id' => $child->id,
        ]);

        Product::factory()->create(['name' => 'Brass Kettle', 'category_id' => $child->id]);
        Product::factory()->create(['name' => 'Cordless Kettle', 'category_id' => $leaf->id]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('View all Kitchen')
            ->assertSee('Kettles')
            ->assertSee('Electric Kettles')
            ->assertSee(route('frontend.category', ['category' => $leaf->slug]), false);
    }

    /**
     * The home page opens two department shelves; the rest wait for the feed to ask.
     */
    public function test_only_two_department_shelves_ship_with_the_first_page(): void
    {
        foreach (['Alpha', 'Bravo', 'Charlie'] as $name) {
            $category = Category::factory()->create([
                'name' => $name,
                'status' => Category::STATUS_ACTIVE,
            ]);

            Product::factory()->create([
                'name' => $name.' Item',
                'category_id' => $category->id,
            ]);
        }

        // The ten newest products fill the top picks, so these shelves stay untouched.
        $warehouse = Category::factory()->create([
            'name' => 'Warehouse',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 10) as $index) {
            Product::factory()->create([
                'name' => 'Warehouse Item '.$index,
                'category_id' => $warehouse->id,
            ]);
        }

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('View all Alpha')
            ->assertSee('View all Bravo')
            ->assertDontSee('View all Charlie')
            ->assertSee('data-has-more="true"', false);
    }

    public function test_the_next_department_shelf_arrives_from_the_feed_endpoint(): void
    {
        foreach (['Alpha', 'Bravo', 'Charlie'] as $name) {
            $category = Category::factory()->create([
                'name' => $name,
                'status' => Category::STATUS_ACTIVE,
            ]);

            Product::factory()->create([
                'name' => $name.' Item',
                'category_id' => $category->id,
            ]);
        }

        $warehouse = Category::factory()->create([
            'name' => 'Warehouse',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 10) as $index) {
            Product::factory()->create([
                'name' => 'Warehouse Item '.$index,
                'category_id' => $warehouse->id,
            ]);
        }

        $this->getJson(route('frontend.sections', ['page' => 2]))
            ->assertOk()
            ->assertJson(['has_more' => false])
            ->assertSee('View all Charlie', false);
    }

    public function test_a_department_shelf_holds_at_most_ten_products(): void
    {
        $category = Category::factory()->create([
            'name' => 'Pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 20) as $index) {
            Product::factory()->create([
                'name' => 'Pantry Item '.$index,
                'category_id' => $category->id,
            ]);
        }

        $warehouse = Category::factory()->create([
            'name' => 'Warehouse',
            'status' => Category::STATUS_ACTIVE,
        ]);

        foreach (range(1, 10) as $index) {
            Product::factory()->create([
                'name' => 'Warehouse Item '.$index,
                'category_id' => $warehouse->id,
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pantry Item 20')
            ->assertDontSee('Pantry Item 10');
    }
}
