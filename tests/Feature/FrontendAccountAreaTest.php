<?php

namespace Tests\Feature;

use App\Frontend\Cart;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FrontendAccountAreaTest extends TestCase
{
    use RefreshDatabase;

    private function customer(): Customer
    {
        return Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'password' => 'secret-shop-1',
        ]);
    }

    private function order(Customer $customer, string $status, string $address = 'House 4, Mirpur'): Order
    {
        $order = Order::query()->create([
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $address,
            'status' => $status,
            'payment_method' => 'cod',
            'delivery_charge' => 60,
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => 0,
        ]);

        $order->items()->create([
            'product_id' => null,
            'name' => 'Brass Kettle',
            'sku' => 'KET-001',
            'unit_price' => 1000,
            'quantity' => 1,
            'total' => 1000,
        ]);

        $order->refreshTotals();

        return $order;
    }

    public function test_the_dashboard_counts_only_this_customers_orders(): void
    {
        $customer = $this->customer();

        $this->order($customer, Order::STATUS_NEW);
        $this->order($customer, Order::STATUS_CONFIRMED);
        $this->order($customer, Order::STATUS_CANCELLED);
        $this->order($customer, Order::STATUS_DELIVERED);
        $this->order($customer, Order::STATUS_RETURNED);

        $other = Customer::query()->create(['name' => 'Other', 'phone' => '01700000000']);
        $this->order($other, Order::STATUS_DELIVERED);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.account.dashboard'))
            ->assertOk()
            ->assertViewHas('total', 5)
            ->assertViewHas('counts', function ($counts): bool {
                return (int) ($counts[Order::STATUS_CONFIRMED] ?? 0) === 1
                    && (int) ($counts[Order::STATUS_CANCELLED] ?? 0) === 1
                    && (int) ($counts[Order::STATUS_DELIVERED] ?? 0) === 1
                    && (int) ($counts[Order::STATUS_RETURNED] ?? 0) === 1;
            });
    }

    public function test_the_order_list_filters_by_status(): void
    {
        $customer = $this->customer();
        $delivered = $this->order($customer, Order::STATUS_DELIVERED);
        $cancelled = $this->order($customer, Order::STATUS_CANCELLED);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.account.orders.index', ['status' => Order::STATUS_DELIVERED]))
            ->assertOk()
            ->assertSee('#'.str_pad((string) $delivered->id, 6, '0', STR_PAD_LEFT))
            ->assertDontSee('#'.str_pad((string) $cancelled->id, 6, '0', STR_PAD_LEFT));
    }

    public function test_another_customers_order_is_not_found(): void
    {
        $customer = $this->customer();
        $other = Customer::query()->create(['name' => 'Other', 'phone' => '01700000000']);
        $order = $this->order($other, Order::STATUS_NEW);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.account.orders.show', $order))
            ->assertNotFound();
    }

    public function test_the_account_order_shows_address_and_courier_tracking(): void
    {
        $customer = $this->customer();
        $order = $this->order($customer, Order::STATUS_SHIPPED, 'Secret Address 42');
        $courier = Courier::factory()->create(['name' => 'Steadfast']);

        OrderShipment::query()->create([
            'order_id' => $order->id,
            'courier_id' => $courier->id,
            'tracking_id' => 'SF123456789',
            'state' => OrderShipment::STATE_CREATED,
            'submitted_at' => now(),
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.account.orders.show', $order))
            ->assertOk()
            ->assertSee('Secret Address 42')
            ->assertSee('Steadfast')
            ->assertSee('SF123456789')
            ->assertSee('Brass Kettle');
    }

    public function test_profile_updates_the_name_and_ignores_a_crafted_phone(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')
            ->put(route('frontend.account.profile.update'), [
                'name' => 'Rina Updated',
                'phone' => '01700000000',
            ])
            ->assertRedirect(route('frontend.account.profile.edit'));

        $customer->refresh();

        $this->assertSame('Rina Updated', $customer->name);
        $this->assertSame('01992222098', $customer->phone);
    }

    public function test_the_password_changes_only_with_the_current_one(): void
    {
        $customer = $this->customer();

        $this->actingAs($customer, 'customer')
            ->put(route('frontend.account.profile.password'), [
                'current_password' => 'not-my-password',
                'password' => 'new-secret-1',
                'password_confirmation' => 'new-secret-1',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($customer, 'customer')
            ->put(route('frontend.account.profile.password'), [
                'current_password' => 'secret-shop-1',
                'password' => 'new-secret-1',
                'password_confirmation' => 'new-secret-1',
            ])
            ->assertRedirect(route('frontend.account.profile.edit'));

        $this->assertTrue(Hash::check('new-secret-1', $customer->fresh()->password));
    }

    public function test_signed_in_checkout_prefills_and_locks_the_phone(): void
    {
        $customer = $this->customer();
        $product = Product::factory()->create(['original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['charge' => 50]);

        app(Cart::class)->add($product, 1);

        $this->actingAs($customer, 'customer')
            ->get(route('frontend.checkout'))
            ->assertOk()
            ->assertSee('value="01992222098"', false)
            ->assertSee('readonly', false);

        $this->actingAs($customer, 'customer')
            ->post(route('frontend.checkout.store'), [
                'name' => 'Rina Akter',
                'phone' => '01700000000',
                'address' => 'House 4, Mirpur',
                'delivery_area_id' => $area->id,
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame($customer->id, $order->customer_id);
        $this->assertSame('01992222098', $order->phone);
    }
}
