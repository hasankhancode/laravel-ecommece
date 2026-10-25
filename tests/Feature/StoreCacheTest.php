<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_refreshed_after_a_save(): void
    {
        Setting::current()->update(['site_name' => 'First name']);

        $this->assertSame('First name', Setting::current()->site_name);

        Setting::current()->update(['site_name' => 'Second name']);

        $this->assertSame('Second name', Setting::current()->site_name);
    }

    public function test_home_page_cache_is_cleared_when_a_product_changes(): void
    {
        $category = Category::factory()->create([
            'name' => 'Gadgets',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::factory()->create([
            'name' => 'Old Product Name',
            'category_id' => $category->id,
            'published' => true,
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Old Product Name');

        $product->update(['name' => 'New Product Name']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('New Product Name')
            ->assertDontSee('Old Product Name');
    }

    public function test_navigation_cache_is_cleared_when_a_category_changes(): void
    {
        $category = Category::factory()->create([
            'name' => 'Old Category',
            'slug' => 'old-category',
            'status' => Category::STATUS_ACTIVE,
        ]);

        $this->get(route('home'))->assertOk()->assertSee('Old Category');

        $category->update(['name' => 'New Category', 'slug' => 'new-category']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('New Category')
            ->assertDontSee('Old Category');
    }

    public function test_category_listing_cache_is_cleared_when_a_product_changes(): void
    {
        $category = Category::factory()->create([
            'name' => 'Gadgets',
            'slug' => 'gadgets',
            'status' => Category::STATUS_ACTIVE,
        ]);
        $product = Product::factory()->create([
            'name' => 'Old Mouse',
            'category_id' => $category->id,
            'published' => true,
        ]);

        $this->get(route('frontend.category', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('Old Mouse');

        $product->update(['name' => 'New Mouse']);

        $this->get(route('frontend.category', ['category' => $category->slug]))
            ->assertOk()
            ->assertSee('New Mouse')
            ->assertDontSee('Old Mouse');
    }
}
