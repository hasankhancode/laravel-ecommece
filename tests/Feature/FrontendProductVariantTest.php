<?php

namespace Tests\Feature;

use App\Frontend\Cart;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendProductVariantTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_with_options_asks_for_one_before_adding(): void
    {
        $product = Product::factory()->create(['name' => 'Linen Shirt', 'original_price' => 1000]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id,
            'name' => 'Blue / M',
            'option_values' => ['Colour' => 'Blue', 'Size' => 'M'],
        ]);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('Choose an option')
            ->assertSee('Blue / M')
            ->assertSee('value="'.$variant->id.'"', false);

        $this->postJson(route('frontend.cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertStatus(422);

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_adding_a_chosen_option_writes_a_variant_line(): void
    {
        $product = Product::factory()->create(['name' => 'Linen Shirt', 'original_price' => 1000]);
        $variant = ProductVariant::factory()->priced(1200)->create([
            'product_id' => $product->id,
            'name' => 'Blue / M',
            'option_values' => ['Colour' => 'Blue', 'Size' => 'M'],
        ]);

        $this->postJson(route('frontend.cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ])->assertOk();

        $line = app(Cart::class)->lines()->first();

        $this->assertSame($variant->id, $line['variant']->id);
        $this->assertSame(1200.0, $line['unit_price']);
        $this->assertSame(2400.0, $line['total']);
        $this->assertSame(2, $line['quantity']);
    }

    public function test_a_variant_line_reaches_the_order_with_its_option(): void
    {
        $product = Product::factory()->create(['name' => 'Linen Shirt', 'original_price' => 1000]);
        $variant = ProductVariant::factory()->priced(1200)->create([
            'product_id' => $product->id,
            'name' => 'Blue / M',
            'option_values' => ['Colour' => 'Blue', 'Size' => 'M'],
            'sku' => 'LS-001-BLM',
        ]);
        $area = DeliveryArea::factory()->create(['charge' => 50]);

        app(Cart::class)->add($product, 1, $variant);

        $this->post(route('frontend.checkout.store'), [
            'name' => 'Rina Akter',
            'phone' => '01992222098',
            'address' => 'House 4, Mirpur',
            'delivery_area_id' => $area->id,
        ])->assertRedirect();

        $item = Order::query()->firstOrFail()->items()->firstOrFail();

        $this->assertSame($variant->id, $item->variant_id);
        $this->assertSame('Blue / M', $item->variant_name);
        $this->assertSame('LS-001-BLM', $item->sku);
        $this->assertSame('1200.00', $item->unit_price);
    }

    public function test_a_listing_card_offers_options_instead_of_a_direct_add(): void
    {
        $product = Product::factory()->create(['name' => 'Linen Shirt']);
        ProductVariant::factory()->create(['product_id' => $product->id]);

        $this->get(route('frontend.search'))
            ->assertOk()
            ->assertSee('Choose options')
            ->assertSee(route('frontend.product', $product), false);
    }

    public function test_a_quantity_change_keeps_the_chosen_variant_line(): void
    {
        $product = Product::factory()->create(['name' => 'Linen Shirt', 'original_price' => 1000]);
        $variant = ProductVariant::factory()->priced(1200)->create([
            'product_id' => $product->id,
            'name' => 'Blue / M',
            'option_values' => ['Colour' => 'Blue', 'Size' => 'M'],
        ]);

        app(Cart::class)->add($product, 1, $variant);

        $this->patchJson(route('frontend.cart.update', $product), [
            'variant_id' => $variant->id,
            'quantity' => 3,
        ])->assertOk();

        $line = app(Cart::class)->lines()->first();

        $this->assertSame($variant->id, $line['variant']->id);
        $this->assertSame(3, $line['quantity']);
    }
}
