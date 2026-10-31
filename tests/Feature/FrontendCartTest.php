<?php

namespace Tests\Feature;

use App\Frontend\Cart;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_is_added_to_the_bag_and_the_count_rises(): void
    {
        $product = Product::factory()->create(['original_price' => 1200]);

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect();

        $this->assertSame(1, app(Cart::class)->count());
        $this->assertTrue(app(Cart::class)->has($product));

        $this->get(route('home'))->assertSee('data-cart-count', false);
    }

    public function test_adding_the_same_product_again_raises_its_line(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 1]);
        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertSame(3, app(Cart::class)->count());
        $this->assertCount(1, app(Cart::class)->lines());
    }

    public function test_a_line_never_passes_the_cap(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => Cart::MAX_QUANTITY]);
        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 5]);

        $this->assertSame(Cart::MAX_QUANTITY, app(Cart::class)->count());
    }

    public function test_a_quantity_over_the_cap_is_refused_by_the_request(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => Cart::MAX_QUANTITY + 1])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_a_sold_out_product_is_refused(): void
    {
        $product = Product::factory()->outOfStock()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_an_unpublished_product_cannot_be_added(): void
    {
        $product = Product::factory()->draft()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id])
            ->assertNotFound();
    }

    public function test_a_line_can_be_set_to_an_exact_quantity(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->patch(route('frontend.cart.update', $product), ['quantity' => 5])->assertRedirect();

        $this->assertSame(5, app(Cart::class)->count());
    }

    public function test_zero_removes_the_line(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->patch(route('frontend.cart.update', $product), ['quantity' => 0])->assertRedirect();

        $this->assertSame(0, app(Cart::class)->count());
    }

    public function test_a_line_can_be_removed_outright(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id]);
        $this->delete(route('frontend.cart.destroy', $product))->assertRedirect();

        $this->assertSame(0, app(Cart::class)->count());
        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_the_subtotal_is_read_from_the_catalog_not_the_session(): void
    {
        $product = Product::factory()->create(['original_price' => 1500, 'discount_type' => Product::DISCOUNT_NONE]);

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id, 'quantity' => 2]);

        $this->assertSame(3000.0, app(Cart::class)->subtotal());
    }

    public function test_the_panel_answers_with_the_bag_body_and_its_count(): void
    {
        $product = Product::factory()->create(['name' => 'Copper Cup']);

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id]);

        $response = $this->getJson(route('frontend.cart.panel'))
            ->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonStructure(['html', 'count', 'subtotal']);

        $this->assertSame((float) $product->price, (float) $response->json('subtotal'));
    }

    public function test_a_product_withdrawn_from_the_catalog_falls_out_of_the_bag(): void
    {
        $product = Product::factory()->create();

        $this->post(route('frontend.cart.store'), ['product_id' => $product->id]);

        $product->update(['published' => false]);

        $this->assertCount(0, app(Cart::class)->lines());
        $this->assertSame(0, app(Cart::class)->count());
    }
}
