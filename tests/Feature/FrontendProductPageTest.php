<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_published_product_opens_with_its_gallery_and_buy_actions(): void
    {
        $category = Category::factory()->create([
            'name' => 'Pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $product = Product::factory()->create([
            'name' => 'Brass Kettle',
            'category_id' => $category->id,
            'description' => '<p>A kettle that lasts.</p>',
        ]);

        ProductImage::factory()->count(2)->sequence(
            ['position' => 0],
            ['position' => 1],
        )->create(['product_id' => $product->id]);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('Brass Kettle')
            ->assertSee('A kettle that lasts.')
            ->assertSee('data-gallery-thumb', false)
            ->assertSee('data-zoomable', false)
            ->assertSee('data-product-bar', false)
            ->assertSee('id="product-buy-form"', false)
            ->assertSee('Add to cart')
            ->assertSee('Buy now')
            ->assertSee('Description');
    }

    public function test_a_changed_short_description_is_shown_without_needing_a_full_stop(): void
    {
        $product = Product::factory()->create([
            'name' => 'Brass Kettle',
            'short_description' => 'Fresh summary without a full stop',
            'description' => '<p>The old body text.</p>',
        ]);

        $html = $this->get(route('frontend.product', $product))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/text-ink-soft">\s*Fresh summary without a full stop\s*</', $html);
    }

    public function test_removing_the_short_description_hides_it_from_the_product_page(): void
    {
        $product = Product::factory()->create([
            'name' => 'Brass Kettle',
            'short_description' => null,
            'description' => '<p>The long description still shows.</p>',
        ]);

        $html = $this->get(route('frontend.product', $product))->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/class="mt-4 max-w-\[56ch\]/', $html);
        $this->assertStringContainsString('The long description still shows.', $html);
    }

    public function test_a_draft_product_is_not_found(): void
    {
        $product = Product::factory()->draft()->create();

        $this->get(route('frontend.product', $product))->assertNotFound();
    }

    public function test_related_products_come_from_the_same_department_first(): void
    {
        $category = Category::factory()->create([
            'name' => 'Pantry',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $elsewhere = Category::factory()->create([
            'name' => 'Garden',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $product = Product::factory()->create([
            'name' => 'Brass Kettle',
            'category_id' => $category->id,
        ]);

        Product::factory()->create([
            'name' => 'Copper Pot',
            'category_id' => $category->id,
        ]);
        Product::factory()->create([
            'name' => 'Watering Can',
            'category_id' => $elsewhere->id,
        ]);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('Related Products')
            ->assertSee('Copper Pot');
    }

    public function test_a_product_without_neighbours_says_so_in_the_related_section(): void
    {
        $product = Product::factory()->create(['name' => 'Lonely Kettle']);

        $this->get(route('frontend.product', $product))
            ->assertOk()
            ->assertSee('No related product found')
            ->assertDontSee('Related Products');
    }

    public function test_a_product_card_links_to_its_detail_page(): void
    {
        $product = Product::factory()->create(['name' => 'Brass Kettle']);

        $this->get(route('frontend.search'))
            ->assertOk()
            ->assertSee(route('frontend.product', $product), false);
    }
}
