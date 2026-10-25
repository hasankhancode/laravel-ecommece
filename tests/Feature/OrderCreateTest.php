<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::factory()->create();

        $admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($admin, 'admin');
    }

    public function test_the_order_form_lists_the_catalog(): void
    {
        $product = Product::factory()->create(['name' => 'Wireless Headphones Pro']);

        $this->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Wireless Headphones Pro')
            ->assertSee($product->price);
    }

    public function test_the_form_narrows_the_catalog_to_one_category(): void
    {
        $category = Category::factory()->create(['name' => 'Audio']);

        Product::factory()->create(['name' => 'Headphones', 'category_id' => $category->id]);
        Product::factory()->create(['name' => 'Sofa']);

        $this->get(route('admin.orders.create', ['category' => $category->id]))
            ->assertOk()
            ->assertSee('Headphones')
            ->assertDontSee('Sofa');
    }

    public function test_an_order_is_created_with_its_lines_and_its_first_status_step(): void
    {
        $product = Product::factory()->create([
            'name' => 'Headphones',
            'sku' => 'HEA-001',
            'original_price' => 2500,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $this->store([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $order = Order::query()->firstOrFail();

        $this->assertSame('Rakib Hasan', $order->name);
        $this->assertSame('01712345678', $order->phone);
        $this->assertSame('5000.00', $order->subtotal);
        $this->assertSame('5060.00', $order->total);
        $this->assertSame('2500.00', $order->items()->value('unit_price'));
        $this->assertSame(2, (int) $order->items()->value('quantity'));

        $this->assertSame(
            [[null, 'new']],
            $order->statusHistories()->get(['from_status', 'to_status'])->map(
                fn ($step): array => [$step->from_status, $step->to_status],
            )->all(),
        );
    }

    public function test_the_line_price_comes_from_the_catalog_not_the_form(): void
    {
        $product = Product::factory()->create([
            'original_price' => 1000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $this->store([
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => '0.01'],
            ],
        ]);

        $this->assertSame('1000.00', Order::query()->firstOrFail()->items()->value('unit_price'));
    }

    public function test_a_percentage_discount_over_one_hundred_is_refused(): void
    {
        $product = Product::factory()->create();

        $this->post(route('admin.orders.store'), $this->payload([
            'discount_type' => 'percent',
            'discount_value' => '120',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]))->assertSessionHasErrors('discount_value');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_an_order_needs_at_least_one_item(): void
    {
        $this->post(route('admin.orders.store'), $this->payload(['items' => []]))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_new_order_cannot_keep_a_line_of_another_order(): void
    {
        $other = Order::factory()->withItems()->create();
        $foreign = $other->items()->firstOrFail();

        // A kept line belongs to the order it came from, and a new order is not it.
        $this->post(route('admin.orders.store'), $this->payload([
            'items' => [['id' => $foreign->id, 'quantity' => 1]],
        ]))->assertSessionHasErrors('items.0.id');

        // The other order is the only one there is.
        $this->assertSame(1, Order::query()->count());
    }

    public function test_a_line_pointing_at_no_product_is_refused(): void
    {
        $this->post(route('admin.orders.store'), $this->payload([
            'items' => [['product_id' => '', 'quantity' => 1]],
        ]))->assertSessionHasErrors('items.0.product_id');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_second_order_for_the_same_number_reuses_the_customer(): void
    {
        $product = Product::factory()->create();

        $this->store([
            'phone' => '+8801712345678',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $this->store([
            'phone' => '01712345678',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame(2, Order::query()->count());
        $this->assertSame(2, Customer::query()->firstOrFail()->orderCount());
    }

    public function test_the_lookup_answers_with_the_history_of_the_number(): void
    {
        $product = Product::factory()->create();

        $this->store([
            'address' => 'House 4, Road 2, Dhanmondi',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);

        $this->getJson(route('admin.customers.lookup', ['phone' => '01712345678']))
            ->assertOk()
            ->assertJson([
                'found' => true,
                'name' => 'Rakib Hasan',
                'order_count' => 1,
                'addresses' => ['House 4, Road 2, Dhanmondi'],
            ]);
    }

    public function test_the_lookup_answers_for_a_number_nobody_holds(): void
    {
        $this->getJson(route('admin.customers.lookup', ['phone' => '01799999999']))
            ->assertOk()
            ->assertJson(['found' => false, 'order_count' => 0, 'addresses' => []]);
    }

    public function test_the_picker_answers_with_cards_and_the_page_after_them(): void
    {
        Product::factory()->count(15)->create();

        $response = $this->getJson(route('admin.orders.products'))
            ->assertOk()
            ->assertJsonPath('next_page', 2)
            ->assertJsonPath('total', 15);

        $this->assertStringContainsString('data-product-card', $response->json('html'));
    }

    public function test_the_picker_narrows_to_a_sub_sub_category(): void
    {
        $category = Category::factory()->create();
        $subcategory = Category::factory()->under($category)->create();
        $subsubcategory = Category::factory()->under($subcategory)->create();

        Product::factory()->create(['name' => 'Deep product', 'category_id' => $subsubcategory->id]);
        Product::factory()->create(['name' => 'Shallow product', 'category_id' => $category->id]);

        $response = $this->getJson(route('admin.orders.products', [
            'subsubcategory' => $subsubcategory->id,
        ]))->assertOk();

        $this->assertSame(1, $response->json('total'));
        $this->assertStringContainsString('Deep product', $response->json('html'));
        $this->assertStringNotContainsString('Shallow product', $response->json('html'));
    }

    public function test_a_failed_save_comes_back_with_the_error_under_its_field(): void
    {
        $this->from(route('admin.orders.create'))
            ->followingRedirects()
            ->post(route('admin.orders.store'), $this->payload(['items' => [], 'address' => '']))
            ->assertOk()
            // The field's own error, where the field is.
            ->assertSee('id="address-error"', false)
            ->assertSee('aria-invalid="true"', false)
            // And the one message that belongs to no field.
            ->assertSee('An order needs at least one item.', false)
            ->assertDontSee('There is a problem', false);
    }

    public function test_the_picker_is_reachable_by_keyboard_and_says_when_it_is_busy(): void
    {
        Product::factory()->create();

        $this->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('data-skeleton', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-order-toast', false)
            ->assertSee('tabindex="0"', false)
            ->assertSee('data-products-clear', false)
            // The picker is always three cards to a row.
            ->assertSee('grid-cols-3', false);
    }

    public function test_a_product_with_variants_carries_its_options_for_the_dialog(): void
    {
        $product = Product::factory()->create(['name' => 'Heavy Tee']);

        ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Black / M',
            'sku' => 'TEE-BM',
            'price' => null,
        ]);

        $html = $this->getJson(route('admin.orders.products'))->assertOk()->json('html');

        $this->assertStringContainsString('data-variant-options', $html);
        $this->assertStringContainsString('data-variant-name="Black / M"', $html);
        $this->assertStringContainsString('Has variants', $html);
    }

    public function test_the_order_form_and_the_product_filter_are_separate_forms(): void
    {
        Product::factory()->create();

        $this->get(route('admin.orders.create'))
            ->assertOk()
            // A form inside a form is dropped by the parser, so the filter is a sibling
            // and its controls reach it by name.
            ->assertSee('id="product-filter"', false)
            ->assertSee('form="product-filter"', false)
            ->assertSee('name="subsubcategory"', false)
            ->assertSee('data-product-picker', false)
            ->assertSee('action="'.route('admin.orders.store').'"', false);
    }

    public function test_a_variant_from_another_product_is_refused(): void
    {
        $product = Product::factory()->create();
        $other = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $other->id]);

        $this->post(route('admin.orders.store'), $this->payload([
            'items' => [['product_id' => $product->id, 'variant_id' => $variant->id, 'quantity' => 1]],
        ]))->assertSessionHasErrors('items.0.variant_id');

        $this->assertSame(0, Order::query()->count());
    }

    /**
     * The payload the order form sends, with the fields a test does not care about.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi',
            'status' => 'new',
            'delivery_charge' => '60',
            'discount_type' => 'none',
            'discount_value' => '0',
            'paid' => '0',
            ...$overrides,
        ];
    }

    /**
     * Take an order down through the console, the way the form does.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function store(array $overrides = []): void
    {
        $this->post(route('admin.orders.store'), $this->payload($overrides))
            ->assertRedirect(route('admin.orders.index'));
    }
}
