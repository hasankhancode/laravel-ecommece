<?php

namespace Tests\Feature;

use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;
use Database\Seeders\CourierSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourierTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The seeder puts the courier's mark on the public disk.
        Storage::fake('public');
    }

    public function test_a_courier_secret_is_encrypted_at_rest(): void
    {
        $courier = Courier::factory()->pathao()->create();

        $raw = DB::table('couriers')->where('id', $courier->getKey())->first();

        $this->assertNotSame('test-client-secret', $raw->client_secret);
        $this->assertNotSame('merchant-password', $raw->password);
        $this->assertSame('test-client-secret', $courier->fresh()->client_secret);
        $this->assertSame('merchant-password', $courier->fresh()->password);
    }

    public function test_a_courier_is_configurable_only_when_every_credential_is_filled(): void
    {
        $this->assertTrue(Courier::factory()->pathao()->make()->isConfigured());

        $half = Courier::factory()->pathao()->make(['client_secret' => null]);

        $this->assertFalse($half->isConfigured());
    }

    public function test_a_token_is_usable_until_the_margin_before_its_expiry(): void
    {
        $fresh = Courier::factory()->pathao()->make([
            'access_token' => 'a-token',
            'token_expires_at' => now()->addMinutes(5),
        ]);

        $almost = Courier::factory()->pathao()->make([
            'access_token' => 'a-token',
            'token_expires_at' => now()->addSeconds(30),
        ]);

        $this->assertTrue($fresh->hasUsableToken());
        $this->assertFalse($almost->hasUsableToken(), 'A token inside the margin is renewed before it is spent.');
    }

    public function test_an_order_holds_one_shipment_and_the_table_is_what_says_so(): void
    {
        $order = Order::factory()->create();

        OrderShipment::factory()->create(['order_id' => $order->getKey()]);

        $this->expectException(QueryException::class);

        OrderShipment::factory()->create(['order_id' => $order->getKey()]);
    }

    public function test_only_a_booking_that_did_not_land_asks_for_action(): void
    {
        $this->assertTrue(OrderShipment::factory()->failed()->make()->needsAction());
        $this->assertTrue(OrderShipment::factory()->unknown()->make()->needsAction());

        $created = OrderShipment::factory()->make();
        $manual = OrderShipment::factory()->make(['state' => OrderShipment::STATE_MANUAL, 'tracking_id' => 'typed-by-hand']);

        $this->assertFalse($created->needsAction());
        $this->assertFalse($manual->needsAction());
        $this->assertTrue($created->isBooked());
        $this->assertTrue($manual->isBooked());
    }

    public function test_the_seeder_lands_one_switched_off_static_courier_of_each_kind_however_often_it_runs(): void
    {
        $this->seed(CourierSeeder::class);
        $this->seed(CourierSeeder::class);

        $this->assertSame(2, Courier::query()->count());

        $pathao = Courier::query()->where('slug', 'pathao')->sole();
        $steadfast = Courier::query()->where('slug', 'steadfast')->sole();

        foreach ([$pathao, $steadfast] as $courier) {
            $this->assertTrue($courier->is_static);
            $this->assertFalse($courier->active, 'A static courier is not selectable until it is configured.');
            $this->assertFalse($courier->isConfigured());
            $this->assertNotNull($courier->logo_path);
        }

        $this->assertTrue($pathao->isPathao());
        $this->assertTrue($steadfast->isSteadfast());
    }

    public function test_a_courier_without_a_logo_draws_its_own_letter(): void
    {
        $this->assertSame('S', Courier::factory()->make(['name' => 'steadfast'])->monogram());
        $this->assertSame('P', Courier::factory()->pathao()->make()->monogram());
    }
}
