<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSkuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Admin::factory()->create();

        $admin->roles()->attach(Role::factory()->create([
            'slug' => config('admin.super_admin_role'),
        ]));

        $this->actingAs($admin, 'admin');
    }

    public function test_a_short_description_can_be_cleared_from_the_product_form(): void
    {
        $product = Product::factory()->create([
            'name' => 'Wireless Headphones Pro',
            'short_description' => 'Old summary',
        ]);

        $this->put(route('admin.products.update', $product), $this->payload([
            'name' => 'Wireless Headphones Pro',
            'short_description' => '',
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertNull($product->refresh()->short_description);
    }

    public function test_a_short_description_change_is_saved(): void
    {
        $product = Product::factory()->create([
            'name' => 'Wireless Headphones Pro',
            'short_description' => 'Old summary',
        ]);

        $this->put(route('admin.products.update', $product), $this->payload([
            'name' => 'Wireless Headphones Pro',
            'short_description' => 'New summary',
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertSame('New summary', $product->refresh()->short_description);
    }

    public function test_saving_the_description_twice_does_not_add_spaces(): void
    {
        $product = Product::factory()->create([
            'name' => 'Wireless Headphones Pro',
            'description' => '<p>Hello world</p>',
        ]);

        $html = '<p>Hello    <strong>world</strong>'."\n".'   again</p>';

        foreach (range(1, 3) as $attempt) {
            $this->put(route('admin.products.update', $product), $this->payload([
                'name' => 'Wireless Headphones Pro',
                'description' => $html,
            ]))->assertRedirect(route('admin.products.index'));

            $product->refresh();

            $this->assertSame('<p>Hello <strong>world</strong> again</p>', $product->description);
        }
    }

    public function test_a_product_saved_without_a_sku_is_given_one_from_its_name(): void
    {
        $this->store(['name' => 'Wireless Headphones Pro']);

        $this->assertSame('WHP-001', Product::query()->value('sku'));
    }

    public function test_each_generated_sku_takes_the_next_free_number(): void
    {
        $this->store(['name' => 'Wireless Headphones Pro']);
        $this->store(['name' => 'Wireless Headphones Mini']);
        $this->store(['name' => 'Wireless Headphones Pro']);

        $this->assertSame(
            ['WHM-001', 'WHP-001', 'WHP-002'],
            Product::query()->orderBy('sku')->pluck('sku')->all(),
        );
    }

    public function test_a_typed_sku_is_kept(): void
    {
        $this->store(['name' => 'Wireless Headphones Pro', 'sku' => 'WH-1000']);

        $this->assertSame('WH-1000', Product::query()->value('sku'));
    }

    public function test_a_generated_sku_survives_a_save_that_clears_the_field(): void
    {
        $this->store(['name' => 'Wireless Headphones Pro']);
        $this->store(['name' => 'Wireless Headphones Pro']);

        $first = Product::query()->orderBy('id')->firstOrFail();

        $this->put(route('admin.products.update', $first), $this->payload([
            'name' => 'Wireless Headphones Pro',
            'sku' => '',
        ]))->assertRedirect(route('admin.products.index'));

        $this->assertSame('WHP-001', $first->refresh()->sku);
        $this->assertSame(2, Product::query()->count());
    }

    public function test_a_name_with_no_readable_letters_falls_back_to_a_fixed_prefix(): void
    {
        $this->store(['name' => 'ওয়্যারলেস হেডফোন']);

        $this->assertSame('PRD-001', Product::query()->value('sku'));
    }

    public function test_a_variant_without_a_sku_is_numbered_under_its_product(): void
    {
        $this->store([
            'name' => 'Wireless Headphones Pro',
            'variants' => [
                ['name' => 'Black / M', 'sku' => ''],
                ['name' => 'White / L', 'sku' => ''],
            ],
        ]);

        $this->assertSame(
            ['WHP-001-BML', 'WHP-001-WLH'],
            ProductVariant::query()->orderBy('sku')->pluck('sku')->all(),
        );
    }

    public function test_a_variant_that_carries_its_own_sku_keeps_it(): void
    {
        $this->store([
            'name' => 'Wireless Headphones Pro',
            'variants' => [
                ['name' => 'Black / M', 'sku' => 'WH-1000-BLK-M'],
            ],
        ]);

        $this->assertSame('WH-1000-BLK-M', ProductVariant::query()->value('sku'));
    }

    public function test_two_variants_sharing_a_label_still_get_different_skus(): void
    {
        $this->store([
            'name' => 'Wireless Headphones Pro',
            'variants' => [
                ['name' => 'Black / M', 'sku' => ''],
                ['name' => 'Black / M', 'sku' => ''],
            ],
        ]);

        $this->assertSame(
            ['WHP-001-BML', 'WHP-001-BML-2'],
            ProductVariant::query()->orderBy('sku')->pluck('sku')->all(),
        );
    }

    /**
     * The payload a product form sends, with the fields a test does not care about.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'A product',
            'original_price' => '2500',
            'discount_type' => 'none',
            'discount_value' => '0',
            ...$overrides,
        ];
    }

    /**
     * Save a product through the console, the way the form does.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function store(array $overrides = []): void
    {
        $this->post(route('admin.products.store'), $this->payload($overrides))
            ->assertRedirect(route('admin.products.index'));
    }
}
