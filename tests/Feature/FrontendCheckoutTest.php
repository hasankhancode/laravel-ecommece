<?php

namespace Tests\Feature;

use App\Frontend\Cart;
use App\Frontend\OrderToken;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FrontendCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function addToBag(Product $product, int $quantity = 1): void
    {
        app(Cart::class)->add($product, $quantity);
    }

    public function test_checkout_shows_the_bag_and_delivery_areas(): void
    {
        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['name' => 'Mirpur', 'charge' => 60]);

        $this->addToBag($product, 2);

        $this->get(route('frontend.checkout'))
            ->assertOk()
            ->assertSee('Brass Kettle')
            ->assertSee('Mirpur')
            ->assertSee('Place order');
    }

    public function test_a_low_recaptcha_score_blocks_the_order(): void
    {
        $product = Product::factory()->create(['original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['charge' => 60]);

        Setting::query()->create([
            'recaptcha_enabled' => true,
            'recaptcha_site_key' => 'site-key',
            'recaptcha_secret_key' => 'secret-key',
            'recaptcha_min_score' => 0.5,
        ]);

        $this->addToBag($product);

        $this->get(route('frontend.checkout'))
            ->assertOk()
            ->assertSee('data-recaptcha-site-key="site-key"', false)
            ->assertSee('g-recaptcha-response', false);

        Http::fake([
            'https://www.google.com/recaptcha/api/siteverify' => Http::response([
                'success' => true,
                'score' => 0.1,
                'action' => 'checkout',
            ]),
        ]);

        $this->addToBag($product);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'delivery_area_id' => $area->id,
            'g-recaptcha-response' => 'low-score-token',
        ])->assertSessionHasErrors('g-recaptcha-response');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_cash_on_delivery_order_is_written_and_the_cart_is_cleared(): void
    {
        $product = Product::factory()->create(['name' => 'Brass Kettle', 'original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['charge' => 60]);

        $this->addToBag($product, 2);

        $response = $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'note' => 'Call before coming',
            'delivery_area_id' => $area->id,
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertNotNull($location);

        $token = basename((string) parse_url($location, PHP_URL_PATH));
        $this->assertSame($order->id, OrderToken::orderId($token));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'name' => 'Rina Akter',
            'payment_method' => 'cod',
            'status' => Order::STATUS_NEW,
            'subtotal' => '2000.00',
            'delivery_charge' => '60.00',
            'total' => '2060.00',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'name' => 'Brass Kettle',
            'quantity' => 2,
            'unit_price' => '1000.00',
            'total' => '2000.00',
        ]);

        $this->assertSame(0, app(Cart::class)->count());

        // The thank-you page survives a refresh: the same token resolves again.
        $this->get(route('frontend.order.received', $token))->assertOk()->assertSee('Brass Kettle');
        $this->get(route('frontend.order.received', $token))->assertOk();
    }

    public function test_buy_now_adds_the_item_and_lands_on_checkout(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'redirect' => 'checkout',
        ])->assertRedirect(route('frontend.checkout'));

        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_a_percentage_coupon_is_capped_and_saved_with_the_order(): void
    {
        $product = Product::factory()->create(['original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['charge' => 50]);
        $coupon = Coupon::factory()->percentage(20, 150)->create();

        $this->addToBag($product, 1);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'delivery_area_id' => $area->id,
            'coupon_code' => $coupon->code,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame($coupon->id, $order->coupon_id);
        $this->assertSame('150.00', $order->discount_value);
        $this->assertSame('900.00', $order->total);
        $this->assertSame(1, $coupon->fresh()->used_count);
    }

    public function test_a_free_delivery_coupon_zeroes_the_area_charge(): void
    {
        $product = Product::factory()->create(['original_price' => 500]);
        $area = DeliveryArea::factory()->create(['charge' => 80]);
        $coupon = Coupon::factory()->freeDelivery()->create();

        $this->addToBag($product, 1);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'delivery_area_id' => $area->id,
            'coupon_code' => $coupon->code,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame('0.00', $order->delivery_charge);
        $this->assertSame('500.00', $order->total);
    }

    public function test_a_per_user_coupon_limit_is_counted_from_order_history(): void
    {
        $product = Product::factory()->create(['original_price' => 500]);
        $area = DeliveryArea::factory()->create(['charge' => 50]);
        $coupon = Coupon::factory()->percentage(10)->create(['per_user_limit' => 1]);

        $customer = Customer::query()->create([
            'name' => 'Rina Akter',
            'phone' => '01992222098',
        ]);

        Order::query()->create([
            'customer_id' => $customer->id,
            'coupon_id' => $coupon->id,
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'Old address',
            'status' => Order::STATUS_NEW,
            'delivery_charge' => 50,
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => 0,
        ]);

        $this->addToBag($product, 1);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'delivery_area_id' => $area->id,
            'coupon_code' => $coupon->code,
        ])->assertSessionHasErrors('coupon_code');

        $this->assertSame(1, Order::query()->count());
        $this->assertSame(1, app(Cart::class)->count());
    }

    public function test_coupon_apply_and_remove_update_the_summary_in_place(): void
    {
        $product = Product::factory()->create(['original_price' => 1000]);
        $area = DeliveryArea::factory()->create(['charge' => 50]);
        $coupon = Coupon::factory()->percentage(10)->create();

        $this->addToBag($product, 1);

        $applied = $this->postJson(route('frontend.checkout.coupon.apply'), [
            'coupon_code' => mb_strtolower($coupon->code),
            'delivery_area_id' => $area->id,
        ])->assertOk();

        $html = (string) $applied->json('html');
        $this->assertStringContainsString('৳950', $html);
        $this->assertStringContainsString($coupon->code, $html);

        $removed = $this->deleteJson(route('frontend.checkout.coupon.remove'), [
            'delivery_area_id' => $area->id,
        ])->assertOk();

        $this->assertStringNotContainsString($coupon->code, (string) $removed->json('html'));
    }

    public function test_a_category_coupon_only_discounts_matching_items(): void
    {
        $matching = Category::factory()->create(['name' => 'Kitchen', 'status' => Category::STATUS_ACTIVE]);
        $other = Category::factory()->create(['name' => 'Garden', 'status' => Category::STATUS_ACTIVE]);

        $kettle = Product::factory()->create(['original_price' => 1000, 'category_id' => $matching->id]);
        $can = Product::factory()->create(['original_price' => 500, 'category_id' => $other->id]);

        $area = DeliveryArea::factory()->create(['charge' => 0]);

        $coupon = Coupon::factory()->flat(200)->create([
            'scope' => Coupon::SCOPE_CATEGORIES,
        ]);
        $coupon->categories()->attach($matching->id);

        $this->addToBag($kettle, 1);
        $this->addToBag($can, 1);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Road 2, Mirpur',
            'delivery_area_id' => $area->id,
            'coupon_code' => $coupon->code,
        ])->assertRedirect();

        $order = Order::query()->firstOrFail();

        $this->assertSame('200.00', $order->discount_value);
        $this->assertSame('1300.00', $order->total);
    }

    public function test_a_tampered_order_token_is_not_found(): void
    {
        $this->get(route('frontend.order.received', 'not-a-real-token'))->assertNotFound();
    }
}
