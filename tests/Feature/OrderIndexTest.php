<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderIndexTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::factory()->create(['name' => 'Ayesha Rahman']);

        $this->admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($this->admin, 'admin');
    }

    public function test_the_list_shows_an_order_with_its_customer_and_its_money(): void
    {
        $customer = Customer::factory()->create(['name' => 'Rakib Hasan', 'phone' => '01712345678']);
        $product = Product::factory()->create(['name' => 'Wireless Headphones Pro', 'original_price' => 2500, 'discount_type' => 'none', 'discount_value' => 0]);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi',
            'delivery_charge' => 60,
            'admin_id' => $this->admin->id,
        ]);

        OrderItem::factory()->forProduct($product)->create([
            'order_id' => $order->id,
            'quantity' => 2,
            'total' => '5000.00',
        ]);

        $order->refreshTotals();

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertSee('01712345678')
            ->assertSee('House 4, Road 2, Dhanmondi')
            ->assertSee('Wireless Headphones Pro')
            ->assertSee('tel:01712345678', false)
            ->assertSee('5060.00')
            ->assertSee('Ayesha Rahman')
            ->assertSee('New');
    }

    public function test_the_status_tabs_count_the_work_in_each_state(): void
    {
        Order::factory()->count(2)->create(['status' => Order::STATUS_NEW]);
        Order::factory()->create(['status' => Order::STATUS_SHIPPED]);
        Order::factory()->create(['status' => Order::STATUS_DELIVERED]);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertViewHas('total', 4)
            ->assertViewHas('counts', fn (array $counts): bool => $counts[Order::STATUS_NEW] === 2
                && $counts[Order::STATUS_SHIPPED] === 1
                && $counts[Order::STATUS_DELIVERED] === 1
                && ! isset($counts[Order::STATUS_CANCELLED]));
    }

    public function test_the_list_filters_by_status_name_phone_and_dates(): void
    {
        $recent = Order::factory()->create([
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $otherStatus = Order::factory()->create(['name' => 'Nusrat Jahan', 'phone' => '01898765432']);
        $otherName = Order::factory()->create(['name' => 'Tanvir Ahmed', 'phone' => '01712345678', 'status' => Order::STATUS_CONFIRMED]);
        $older = Order::factory()->create(['name' => 'Kamal Uddin', 'phone' => '01712345678', 'status' => Order::STATUS_CONFIRMED]);

        $recent->created_at = now()->subDays(2);
        $recent->saveQuietly();

        $older->created_at = now()->subDays(40);
        $older->saveQuietly();

        $this->get(route('admin.orders.index', ['status' => Order::STATUS_CONFIRMED]))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertSee('Kamal Uddin')
            ->assertDontSee('Nusrat Jahan');

        $this->get(route('admin.orders.index', ['search' => 'Nusrat']))
            ->assertOk()
            ->assertSee('Nusrat Jahan')
            ->assertDontSee('Rakib Hasan');

        // The one box finds a customer by name or by number: the digits alone still match.
        $this->get(route('admin.orders.index', ['search' => '+8801712345678']))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertDontSee('Nusrat Jahan');

        $this->get(route('admin.orders.index', [
            'from' => now()->subDays(7)->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertSee('Tanvir Ahmed')
            ->assertDontSee('Kamal Uddin');
    }

    public function test_the_date_range_is_a_calendar_with_a_plain_field_behind_it(): void
    {
        Order::factory()->create();

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('data-range-picker', false)
            ->assertSee('data-range-months', false)
            // The browser without script still gets the two date fields.
            ->assertSee('<noscript>', false)
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false);
    }

    public function test_the_list_sorts_either_way(): void
    {
        $newest = Order::factory()->create(['name' => 'Newest order']);
        $oldest = Order::factory()->create(['name' => 'Oldest order']);

        $newest->created_at = now();
        $newest->saveQuietly();

        $oldest->created_at = now()->subDays(5);
        $oldest->saveQuietly();

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->first()->name === 'Newest order');

        $this->get(route('admin.orders.index', ['sort' => 'oldest']))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->first()->name === 'Oldest order');
    }

    public function test_the_page_size_is_chosen_from_the_list_and_anything_else_is_ignored(): void
    {
        Order::factory()->count(25)->create();

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('name="per_page"', false)
            ->assertSee('200 / page')
            ->assertViewHas('orders', fn ($orders): bool => $orders->perPage() === 20
                && $orders->count() === 20);

        $this->get(route('admin.orders.index', ['per_page' => 50]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->perPage() === 50
                && $orders->count() === 25);

        // A size the list does not offer is not a request to widen it.
        $this->get(route('admin.orders.index', ['per_page' => 5000]))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders): bool => $orders->perPage() === 20);
    }

    public function test_an_order_can_be_deleted(): void
    {
        $order = Order::factory()->withItems()->create(['name' => 'Wrong order']);

        $this->delete(route('admin.orders.destroy', $order))
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSoftDeleted($order);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertDontSee('Wrong order');
    }

    public function test_the_edit_form_opens_with_the_order_it_holds(): void
    {
        $product = Product::factory()->create([
            'name' => 'Wireless Headphones Pro',
            'original_price' => 2500,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $order = Order::factory()->create([
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi',
            'status' => Order::STATUS_CONFIRMED,
            'delivery_charge' => 60,
            'paid' => 500,
            'note' => 'Call before delivery',
        ]);

        OrderItem::factory()->forProduct($product)->create([
            'order_id' => $order->id,
            'quantity' => 2,
            'total' => '5000.00',
        ]);

        $this->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee('Order #'.$order->id)
            ->assertSee('Rakib Hasan')
            ->assertSee('House 4, Road 2, Dhanmondi')
            ->assertSee('Call before delivery')
            ->assertSee('Wireless Headphones Pro')
            ->assertSee(route('admin.orders.update', $order), false);
    }

    public function test_saving_an_order_replaces_its_lines_and_writes_the_status_move(): void
    {
        $product = Product::factory()->create([
            'original_price' => 1000,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $other = Product::factory()->create([
            'original_price' => 500,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $order = Order::factory()->create([
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'status' => Order::STATUS_NEW,
        ]);

        OrderItem::factory()->forProduct($product)->create([
            'order_id' => $order->id,
            'quantity' => 1,
            'total' => '1000.00',
        ]);

        $order->refreshTotals();

        // The row an order starts with, the way taking it down writes it.
        $order->statusHistories()->create([
            'admin_id' => $this->admin->id,
            'from_status' => null,
            'to_status' => Order::STATUS_NEW,
        ]);

        $this->put(route('admin.orders.update', $order), [
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi',
            'status' => Order::STATUS_SHIPPED,
            'delivery_charge' => '0',
            'discount_type' => 'none',
            'discount_value' => '0',
            'paid' => '0',
            'items' => [
                ['product_id' => $other->id, 'quantity' => 3],
            ],
        ])->assertRedirect(route('admin.orders.index'));

        $order->refresh();

        $this->assertSame(Order::STATUS_SHIPPED, $order->status);
        $this->assertSame('1500.00', $order->subtotal);
        $this->assertSame('1500.00', $order->total);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame($other->id, $order->items()->value('product_id'));
        $this->assertSame(
            [[null, Order::STATUS_NEW], [Order::STATUS_NEW, Order::STATUS_SHIPPED]],
            $order->statusHistories()->get(['from_status', 'to_status'])
                ->map(fn ($step): array => [$step->from_status, $step->to_status])
                ->all(),
        );
    }

    public function test_an_order_whose_product_left_the_catalog_can_still_be_saved(): void
    {
        $order = Order::factory()->create([
            'name' => 'Five Item Order',
            'status' => Order::STATUS_NEW,
            'delivery_charge' => 0,
        ]);

        $line = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => null,
            'name' => 'Et Perspiciatis',
            'sku' => 'ETP-1234',
            'unit_price' => '1200.00',
            'quantity' => 2,
            'total' => '2400.00',
        ]);

        $order->refreshTotals();

        $this->put(route('admin.orders.update', $order), $this->orderPayload($order, [
            'note' => 'Call before delivery',
            'items' => [
                ['id' => $line->id, 'product_id' => '', 'variant_id' => '', 'quantity' => 3],
            ],
        ]))->assertRedirect(route('admin.orders.index'));

        $order->refresh();

        $this->assertSame('Call before delivery', $order->note);
        $this->assertSame(1, $order->items()->count());

        $saved = $order->items()->firstOrFail();

        // The line keeps what it wrote down, and only the count came from the form.
        $this->assertNull($saved->product_id);
        $this->assertSame('Et Perspiciatis', $saved->name);
        $this->assertSame('ETP-1234', $saved->sku);
        $this->assertSame('1200.00', $saved->unit_price);
        $this->assertSame(3, $saved->quantity);
        $this->assertSame('3600.00', $saved->total);
        $this->assertSame('3600.00', $order->total);
    }

    public function test_a_refused_save_keeps_the_line_a_kept_row_names(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW, 'delivery_charge' => 0]);

        $line = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => null,
            'quantity' => 1,
        ]);

        $this->put(route('admin.orders.update', $order), $this->orderPayload($order, [
            'name' => '',
            'items' => [['id' => $line->id, 'product_id' => '', 'quantity' => 1]],
        ]))->assertSessionHasErrors('name');

        // The second try is the same line, not a row that has forgotten where it came from.
        $this->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee('value="'.$line->id.'"', false)
            ->assertSee('No longer in the catalog');
    }

    public function test_a_line_that_names_nothing_is_refused(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => null]);

        $this->put(route('admin.orders.update', $order), $this->orderPayload($order, [
            'items' => [['product_id' => '', 'quantity' => 1]],
        ]))->assertSessionHasErrors('items.0.product_id');
    }

    public function test_a_line_kept_from_another_order_is_refused(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_NEW]);
        $other = Order::factory()->withItems()->create();
        $foreign = $other->items()->firstOrFail();

        $this->put(route('admin.orders.update', $order), $this->orderPayload($order, [
            'items' => [['id' => $foreign->id, 'quantity' => 1]],
        ]))->assertSessionHasErrors('items.0.id');
    }

    public function test_a_kept_line_and_a_picked_product_are_both_written(): void
    {
        $product = Product::factory()->create([
            'original_price' => 500,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);

        $order = Order::factory()->create(['status' => Order::STATUS_NEW, 'delivery_charge' => 0]);

        $line = OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => null,
            'name' => 'Et Perspiciatis',
            'unit_price' => '1200.00',
            'quantity' => 1,
            'total' => '1200.00',
        ]);

        $this->put(route('admin.orders.update', $order), $this->orderPayload($order, [
            'items' => [
                ['id' => $line->id, 'product_id' => '', 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 4],
            ],
        ]))->assertRedirect(route('admin.orders.index'));

        $order->refresh();

        $this->assertSame(2, $order->items()->count());
        $this->assertSame(
            [['Et Perspiciatis', null, 2], [$product->name, $product->id, 4]],
            $order->items()->get()
                ->map(fn (OrderItem $item): array => [$item->name, $item->product_id, $item->quantity])
                ->all(),
        );

        // 1200 x 2 kept, 500 x 4 picked.
        $this->assertSame('4400.00', $order->total);
    }

    /**
     * The payload the edit form sends, with the lines it sends spelled out.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderPayload(Order $order, array $overrides = []): array
    {
        return [
            'name' => $order->name,
            'phone' => $order->phone,
            'address' => $order->address,
            'status' => $order->status,
            'delivery_charge' => '0',
            'discount_type' => 'none',
            'discount_value' => '0',
            'paid' => '0',
            ...$overrides,
        ];
    }
}
