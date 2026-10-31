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

class CustomerControllerTest extends TestCase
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

    public function test_the_list_shows_every_customer_with_their_trade(): void
    {
        $customer = Customer::factory()->create(['name' => 'Rakib Hasan', 'phone' => '01712345678']);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'delivery_charge' => 0,
            'paid' => 500,
        ]);

        OrderItem::factory()->forProduct($this->product())->create([
            'order_id' => $order->id,
            'quantity' => 1,
            'total' => '2000.00',
        ]);

        $order->refreshTotals();

        $this->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertSee('01712345678')
            // What they have spent, summed over their orders.
            ->assertSee('2000.00');
    }

    public function test_the_list_finds_a_customer_by_name_or_by_number(): void
    {
        Customer::factory()->create(['name' => 'Rakib Hasan', 'phone' => '01712345678']);
        Customer::factory()->create(['name' => 'Nusrat Jahan', 'phone' => '01898765432']);

        $this->get(route('admin.customers.index', ['search' => 'Nusrat']))
            ->assertOk()
            ->assertSee('Nusrat Jahan')
            ->assertDontSee('Rakib Hasan');

        // The number is matched on its digits, so any way of writing it finds the row.
        $this->get(route('admin.customers.index', ['search' => '+8801712345678']))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertDontSee('Nusrat Jahan');
    }

    public function test_a_customers_page_shows_their_orders_addresses_and_contact(): void
    {
        $customer = Customer::factory()->create(['name' => 'Rakib Hasan', 'phone' => '01712345678']);

        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi',
            'delivery_charge' => 60,
            'paid' => 500,
        ]);

        OrderItem::factory()->forProduct($this->product())->create([
            'order_id' => $order->id,
            'quantity' => 2,
            'total' => '5000.00',
        ]);

        $order->refreshTotals();

        $this->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Rakib Hasan')
            ->assertSee('House 4, Road 2, Dhanmondi')
            // The order the customer placed, and the money it carries.
            ->assertSee('5060.00')
            // A phone number is two actions: a call and a chat.
            ->assertSee('tel:01712345678', false)
            ->assertSee('https://wa.me/8801712345678', false);
    }

    public function test_a_binned_order_does_not_count_toward_what_is_owed(): void
    {
        $customer = Customer::factory()->create(['name' => 'Rakib Hasan', 'phone' => '01712345678']);

        $order = Order::factory()->create(['customer_id' => $customer->id, 'paid' => 0]);

        OrderItem::factory()->forProduct($this->product())->create([
            'order_id' => $order->id,
            'quantity' => 1,
            'total' => '2000.00',
        ]);

        $order->refreshTotals();
        $order->delete();

        $this->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertViewHas('outstandingDue', 0.0)
            ->assertViewHas('ordersCount', 0);
    }

    public function test_a_staff_member_without_the_permission_is_refused(): void
    {
        $staff = Admin::factory()->create();

        $this->actingAs($staff, 'admin');

        $this->get(route('admin.customers.index'))->assertForbidden();
    }

    private function product(): Product
    {
        return Product::factory()->create([
            'original_price' => 2500,
            'discount_type' => 'none',
            'discount_value' => 0,
        ]);
    }
}
