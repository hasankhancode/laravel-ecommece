<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendOrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function order(): Order
    {
        $order = Order::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'Secret Address 42, Mirpur',
            'status' => Order::STATUS_SHIPPED,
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
            'quantity' => 2,
            'total' => 2000,
        ]);

        $order->refreshTotals();

        $order->statusHistories()->create([
            'admin_id' => null,
            'from_status' => null,
            'to_status' => Order::STATUS_NEW,
        ]);
        $order->statusHistories()->create([
            'admin_id' => null,
            'from_status' => Order::STATUS_NEW,
            'to_status' => Order::STATUS_SHIPPED,
        ]);

        return $order;
    }

    public function test_the_tracking_form_opens(): void
    {
        $this->get(route('frontend.track-order'))
            ->assertOk()
            ->assertSee('Track your order')
            ->assertSee('Invoice number')
            ->assertSee('Phone number');
    }

    public function test_an_invoice_and_phone_open_the_order(): void
    {
        $order = $this->order();

        $this->post(route('frontend.track-order.lookup'), [
            'invoice' => '#'.str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT),
            'phone' => '+8801992222098',
        ])
            ->assertOk()
            ->assertSee('#'.str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT))
            ->assertSee('Brass Kettle')
            ->assertSee('Shipped')
            ->assertSee('Cash on delivery')
            ->assertDontSee('Secret Address 42');
    }

    public function test_a_wrong_phone_and_a_wrong_invoice_answer_the_same_way(): void
    {
        $order = $this->order();

        $wrongPhone = $this->post(route('frontend.track-order.lookup'), [
            'invoice' => (string) $order->getKey(),
            'phone' => '01700000000',
        ]);

        $wrongInvoice = $this->post(route('frontend.track-order.lookup'), [
            'invoice' => '999999',
            'phone' => '01992222098',
        ]);

        $wrongPhone->assertOk()->assertSee('We could not find an order with those details.');
        $wrongInvoice->assertOk()->assertSee('We could not find an order with those details.');
    }

    public function test_the_courier_and_tracking_number_are_shown_when_booked(): void
    {
        $order = $this->order();
        $courier = Courier::factory()->create(['name' => 'Steadfast']);

        OrderShipment::query()->create([
            'order_id' => $order->id,
            'courier_id' => $courier->id,
            'tracking_id' => 'SF123456789',
            'state' => OrderShipment::STATE_CREATED,
            'submitted_at' => now(),
        ]);

        $this->post(route('frontend.track-order.lookup'), [
            'invoice' => (string) $order->getKey(),
            'phone' => '01992222098',
        ])
            ->assertOk()
            ->assertSee('Steadfast')
            ->assertSee('SF123456789');
    }

    public function test_tracking_attempts_are_throttled(): void
    {
        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->post(route('frontend.track-order.lookup'), [
                'invoice' => '999999',
                'phone' => '01700000000',
            ])->assertOk();
        }

        $this->post(route('frontend.track-order.lookup'), [
            'invoice' => '999999',
            'phone' => '01700000000',
        ])->assertStatus(429);
    }
}
