<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderCourierTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Courier $pathao;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->admin = Admin::factory()->create();
        $this->admin->roles()->attach(Role::factory()->create(['slug' => config('admin.super_admin_role')]));
        $this->actingAs($this->admin, 'admin');

        $this->pathao = Courier::factory()->pathao()->create(['active' => true]);
    }

    public function test_a_confirmed_order_has_to_say_who_carries_it(): void
    {
        Http::fake();

        $this->post(route('admin.orders.store'), $this->payload())
            ->assertSessionHasErrors('courier_id');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_pathao_order_needs_a_city_and_a_zone(): void
    {
        Http::fake();

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $this->pathao->getKey(),
        ]))->assertSessionHasErrors('recipient_city');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_confirmed_order_is_booked_and_the_consignment_becomes_the_tracking_id(): void
    {
        $this->fakePathao();

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
            'recipient_area' => 37,
        ]))->assertRedirect(route('admin.orders.index'));

        $order = Order::query()->sole();
        $shipment = $order->shipment;

        $this->assertSame(OrderShipment::STATE_CREATED, $shipment->state);
        $this->assertSame('CN-77', $shipment->tracking_id);
        $this->assertSame($this->pathao->getKey(), $shipment->courier_id);
        $this->assertSame(37, $shipment->area_id);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/aladdin/api/v1/orders')
            && $request['merchant_order_id'] === (string) $order->getKey()
            && $request['recipient_city'] === 1
            && $request['recipient_zone'] === 298
            && $request['store_id'] === 12345
            && $request['item_quantity'] === 1);
    }

    public function test_the_order_list_shows_the_courier_and_the_tracking_id(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_CONFIRMED]);

        OrderShipment::factory()->create([
            'order_id' => $order->getKey(),
            'courier_id' => $this->pathao->getKey(),
            'tracking_id' => 'CN-99',
        ]);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Pathao')
            ->assertSee('CN-99');
    }

    public function test_a_refused_booking_wears_the_red_row(): void
    {
        $this->fakePathao(['message' => 'recipient_phone must be 11 characters'], 422);

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
        ]))->assertRedirect(route('admin.orders.index'));

        $this->assertSame(OrderShipment::STATE_FAILED, Order::query()->sole()->shipment->state);

        $this->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Courier entry not made — action required');
    }

    public function test_a_server_fault_is_recorded_as_unknown_rather_than_failed(): void
    {
        $this->fakePathao(['message' => 'boom'], 500);

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
        ]))->assertRedirect();

        $this->assertSame(OrderShipment::STATE_UNKNOWN, Order::query()->sole()->shipment->state);
    }

    public function test_a_courier_the_shop_books_by_hand_never_calls_the_courier(): void
    {
        $manual = Courier::factory()->create(['active' => true]);

        Http::fake();

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $manual->getKey(),
            'tracking_id' => 'SF-123',
        ]))->assertRedirect();

        $shipment = Order::query()->sole()->shipment;

        $this->assertSame(OrderShipment::STATE_MANUAL, $shipment->state);
        $this->assertSame('SF-123', $shipment->tracking_id);

        Http::assertNothingSent();
    }

    public function test_a_booked_order_is_not_posted_again(): void
    {
        $this->fakePathao();

        $payload = $this->payload([
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
        ]);

        $this->post(route('admin.orders.store'), $payload)->assertRedirect();

        $order = Order::query()->sole();

        $this->put(route('admin.orders.update', $order), $payload)->assertRedirect();

        // The token and the one parcel. A second save is not a second parcel.
        Http::assertSentCount(2);
    }

    public function test_a_failed_booking_can_be_retried(): void
    {
        $shipment = $this->failedShipment(OrderShipment::STATE_FAILED);

        $this->fakePathao();

        $this->post(route('admin.orders.shipment.retry', $shipment->order))
            ->assertSessionHas('status');

        $shipment->refresh();

        $this->assertSame(OrderShipment::STATE_CREATED, $shipment->state);
        $this->assertSame('CN-77', $shipment->tracking_id);
    }

    public function test_a_timed_out_booking_needs_the_panel_checked_before_a_retry(): void
    {
        $shipment = $this->failedShipment(OrderShipment::STATE_UNKNOWN);

        $this->fakePathao();

        $this->post(route('admin.orders.shipment.retry', $shipment->order))
            ->assertSessionHas('error');

        $this->assertSame(OrderShipment::STATE_UNKNOWN, $shipment->refresh()->state);
        Http::assertNothingSent();

        $this->post(route('admin.orders.shipment.retry', $shipment->order), ['checked' => '1'])
            ->assertSessionHas('status');

        $this->assertSame(OrderShipment::STATE_CREATED, $shipment->refresh()->state);
    }

    public function test_a_tracking_id_by_hand_settles_a_failed_booking(): void
    {
        $shipment = $this->failedShipment(OrderShipment::STATE_FAILED);

        $this->put(route('admin.orders.shipment.tracking', $shipment->order), [
            'tracking_id' => 'CN-BY-HAND',
        ])->assertSessionHas('status');

        $shipment->refresh();

        $this->assertSame(OrderShipment::STATE_MANUAL, $shipment->state);
        $this->assertSame('CN-BY-HAND', $shipment->tracking_id);

        // Settled by hand means settled: there is nothing left to retry.
        $this->post(route('admin.orders.shipment.retry', $shipment->order))->assertNotFound();
    }

    public function test_a_booked_order_cannot_change_courier(): void
    {
        $other = Courier::factory()->create(['active' => true]);

        $shipment = $this->failedShipment(OrderShipment::STATE_CREATED);

        $this->put(route('admin.orders.update', $shipment->order), $this->payload([
            'courier_id' => $other->getKey(),
        ]))->assertSessionHasErrors('courier_id');
    }

    public function test_a_shipped_order_carries_its_courier_too(): void
    {
        $order = Order::factory()->create([
            'status' => Order::STATUS_SHIPPED,
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi, Dhaka',
        ]);

        $this->fakePathao();

        $this->put(route('admin.orders.update', $order), $this->payload([
            'status' => Order::STATUS_SHIPPED,
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
        ]))->assertRedirect();

        $this->assertSame(OrderShipment::STATE_CREATED, $order->fresh()?->shipment?->state);
    }

    public function test_a_shipped_order_can_still_be_a_hand_delivery(): void
    {
        Http::fake();

        $this->post(route('admin.orders.store'), $this->payload(['status' => Order::STATUS_SHIPPED]))
            ->assertSessionHasNoErrors();

        $this->assertNull(Order::query()->sole()->shipment);

        Http::assertNothingSent();
    }

    public function test_a_steadfast_order_books_from_the_address_alone(): void
    {
        $steadfast = $this->steadfast();

        $this->fakeSteadfast();

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $steadfast->getKey(),
        ]))->assertRedirect();

        $order = Order::query()->sole();
        $shipment = $order->shipment;

        $this->assertSame(OrderShipment::STATE_CREATED, $shipment->state);
        $this->assertSame('15BAEB8A', $shipment->tracking_id);
        $this->assertSame('1424107', $shipment->external_id);

        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/create_order')
            && $request['invoice'] === (string) $order->getKey()
            && $request['cod_amount'] === (int) round((float) $order->total)
            && $request['recipient_address'] === 'House 4, Road 2, Dhanmondi, Dhaka'
            // Nothing of Pathao's contract reaches a Steadfast payload.
            && ! array_key_exists('store_id', $request->data())
            && ! array_key_exists('recipient_city', $request->data()));
    }

    public function test_a_steadfast_order_needs_no_city_but_keeps_its_own_limits(): void
    {
        $steadfast = $this->steadfast();

        Http::fake();

        $this->post(route('admin.orders.store'), $this->payload([
            'courier_id' => $steadfast->getKey(),
            'name' => str_repeat('A', 101),
        ]))->assertSessionHasErrors('name');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_a_courier_record_can_be_removed_and_the_order_booked_again(): void
    {
        $shipment = $this->failedShipment(OrderShipment::STATE_CREATED);
        $order = $shipment->order;

        $this->delete(route('admin.orders.shipment.remove', $order))
            ->assertSessionHas('status');

        $this->assertNull($order->fresh()->shipment, 'The record is gone, so the picker comes back.');

        $this->fakePathao();

        $this->put(route('admin.orders.update', $order), $this->payload([
            'status' => Order::STATUS_CONFIRMED,
            'courier_id' => $this->pathao->getKey(),
            'recipient_city' => 1,
            'recipient_zone' => 298,
        ]))->assertRedirect();

        $this->assertSame(OrderShipment::STATE_CREATED, $order->fresh()->shipment?->state);
        $this->assertSame('CN-77', $order->fresh()->shipment?->tracking_id);
    }

    public function test_removing_a_shipment_that_is_not_there_is_refused(): void
    {
        $order = Order::factory()->create(['status' => Order::STATUS_CONFIRMED]);

        $this->delete(route('admin.orders.shipment.remove', $order))
            ->assertSessionHas('error');
    }

    /**
     * The body the order form sends for a confirmed order.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $product = Product::factory()->create();

        return [
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi, Dhaka',
            'status' => Order::STATUS_CONFIRMED,
            'delivery_charge' => '60',
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => '0',
            'paid' => '0',
            'items' => [['product_id' => $product->getKey(), 'quantity' => 1]],
            ...$overrides,
        ];
    }

    /**
     * An order with a shipment in the given state, ready to be retried.
     */
    private function failedShipment(string $state): OrderShipment
    {
        $order = Order::factory()->create([
            'status' => Order::STATUS_CONFIRMED,
            'name' => 'Rakib Hasan',
            'phone' => '01712345678',
            'address' => 'House 4, Road 2, Dhanmondi, Dhaka',
        ]);

        return OrderShipment::factory()->create([
            'order_id' => $order->getKey(),
            'courier_id' => $this->pathao->getKey(),
            'state' => $state,
            'tracking_id' => null,
            'city_id' => 1,
            'zone_id' => 298,
            'last_error' => $state === OrderShipment::STATE_CREATED ? null : 'The recipient phone must be 11 characters.',
        ]);
    }

    /**
     * A courier that answers with a token and a consignment.
     *
     * @param  array<string, mixed>  $order  The order answer, when it is not a success.
     */
    private function fakePathao(array $order = [], int $status = 200): void
    {
        Http::fake([
            '*/issue-token' => Http::response([
                'expires_in' => 3600,
                'access_token' => 'a-token',
                'refresh_token' => 'a-refresh',
            ]),
            '*/aladdin/api/v1/orders' => Http::response($order === [] ? [
                'message' => 'Order Created Successfully',
                'data' => ['consignment_id' => 'CN-77', 'order_status' => 'Pending', 'delivery_fee' => 80],
            ] : $order, $status),
        ]);
    }

    /**
     * The courier that books from its two keys.
     */
    private function steadfast(): Courier
    {
        return Courier::factory()->create([
            'name' => 'Steadfast',
            'driver' => Courier::DRIVER_STEADFAST,
            'is_static' => true,
            'active' => true,
            'api_base_url' => 'https://portal.packzy.example/api/v1',
            'client_id' => 'the-api-key',
            'client_secret' => 'the-secret-key',
        ]);
    }

    private function fakeSteadfast(): void
    {
        Http::fake(['*/create_order' => Http::response([
            'status' => 200,
            'message' => 'Consignment has been created successfully.',
            'consignment' => [
                'consignment_id' => 1424107,
                'tracking_code' => '15BAEB8A',
                'status' => 'in_review',
            ],
        ])]);
    }
}
