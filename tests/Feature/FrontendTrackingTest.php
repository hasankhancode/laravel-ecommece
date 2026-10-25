<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\TrackingIntegration;
use App\Tracking\TrackingManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FrontendTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_browser_integrations_are_printed_and_inactive_ones_are_not(): void
    {
        Http::fake();

        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_FACEBOOK)->create([
            'identifier' => '123456789012345',
        ]);
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_TIKTOK)->create([
            'identifier' => 'TIKTOKPIXEL1',
        ]);
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS)->create([
            'identifier' => 'G-TEST123456',
        ]);
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER)->create([
            'identifier' => 'GTM-TEST123',
        ]);
        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_FACEBOOK)->inactive()->create([
            'identifier' => '999999999999999',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('window.StoreTrackingConfig', false)
            ->assertSee('123456789012345')
            ->assertSee('TIKTOKPIXEL1')
            ->assertSee('G-TEST123456')
            ->assertSee('GTM-TEST123')
            ->assertDontSee('999999999999999')
            ->assertSee('fbevents.js', false)
            ->assertSee('analytics.tiktok.com', false);
    }

    public function test_meta_conversions_api_receives_the_shared_event_id(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['events_received' => 1], 200),
        ]);

        TrackingIntegration::factory()->serverSide()->withToken('META-TOKEN')->create([
            'identifier' => '123456789012345',
        ]);

        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);
        $manager = app(TrackingManager::class);
        $event = $manager->viewContent($product);

        $manager->deliver($event);

        Http::assertSent(function ($request) use ($event): bool {
            return str_contains($request->url(), 'graph.facebook.com/v26.0/123456789012345/events')
                && $request['data'][0]['event_name'] === 'ViewContent'
                && $request['data'][0]['event_id'] === $event->eventId
                && $request['data'][0]['custom_data']['currency'] === 'BDT'
                && $request['data'][0]['action_source'] === 'website';
        });
    }

    public function test_tiktok_events_api_receives_a_hashed_user_and_product(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response(['code' => 0], 200),
        ]);

        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_TIKTOK)
            ->serverSide()
            ->withToken('TIKTOK-TOKEN')
            ->create(['identifier' => 'TIKTOKPIXEL1']);

        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);
        $manager = app(TrackingManager::class);
        $event = $manager->viewContent($product);

        $manager->deliver($event);

        Http::assertSent(function ($request) use ($event, $product): bool {
            return str_contains($request->url(), 'business-api.tiktok.com')
                && $request->hasHeader('Access-Token', 'TIKTOK-TOKEN')
                && $request['pixel_code'] === 'TIKTOKPIXEL1'
                && $request['event'] === 'ViewContent'
                && $request['event_id'] === $event->eventId
                && $request['properties']['currency'] === 'BDT'
                && $request['properties']['contents'][0]['content_id'] === (string) $product->id;
        });
    }

    public function test_purchase_is_sent_to_tiktok_as_complete_payment_with_a_stable_id(): void
    {
        Http::fake([
            'business-api.tiktok.com/*' => Http::response(['code' => 0], 200),
        ]);

        TrackingIntegration::factory()->forPlatform(TrackingIntegration::PLATFORM_TIKTOK)
            ->serverSide()
            ->withToken('TIKTOK-TOKEN')
            ->create(['identifier' => 'TIKTOKPIXEL1']);

        $order = Order::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Mirpur',
            'status' => Order::STATUS_NEW,
            'delivery_charge' => 60,
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => 0,
        ]);

        $order->items()->create([
            'product_id' => null,
            'name' => 'Brass Kettle',
            'unit_price' => 1000,
            'quantity' => 2,
            'total' => 2000,
        ]);
        $order->refreshTotals();

        app(TrackingManager::class)->deliver(app(TrackingManager::class)->purchase($order));

        Http::assertSent(function ($request) use ($order): bool {
            return $request['event'] === 'CompletePayment'
                && $request['event_id'] === 'purchase.'.$order->getKey()
                && $request['properties']['value'] === 2060.0;
        });
    }

    public function test_product_and_checkout_pages_expose_their_browser_events(): void
    {
        Http::fake();

        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('window.StoreTrackingEvents', false)
            ->assertSee('ViewContent')
            ->assertSee($product->name);
    }

    public function test_adding_to_cart_returns_the_shared_event_for_the_pixel(): void
    {
        Http::fake();

        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);

        $this->postJson(route('frontend.cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('tracking.name', 'AddToCart')
            ->assertJsonPath('tracking.currency', 'BDT')
            ->assertJsonStructure(['tracking' => ['event_id', 'contents']]);
    }

    public function test_a_server_integration_without_its_switch_is_not_called(): void
    {
        Http::fake();

        TrackingIntegration::factory()->withToken('META-TOKEN')->create([
            'identifier' => '123456789012345',
            'server_side' => false,
        ]);

        app(TrackingManager::class)->deliver(app(TrackingManager::class)->viewContent(Product::factory()->create()));

        Http::assertNothingSent();
    }
}
