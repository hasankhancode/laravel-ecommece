<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $size = fake()->randomElement(['S', 'M', 'L', 'XL']);
        $colour = fake()->randomElement(['Red', 'Blue', 'Black']);

        return [
            'product_id' => Product::factory(),
            'name' => $colour.' / '.$size,
            'option_values' => ['Size' => $size, 'Colour' => $colour],
            'sku' => strtoupper(Str::random(3)).'-'.fake()->unique()->numberBetween(1000, 999999),
            'price' => null,
            'in_stock' => true,
        ];
    }

    /**
     * Sell this variant at its own price instead of the product's.
     */
    public function priced(float $price): static
    {
        return $this->state(fn (): array => ['price' => $price]);
    }

    /**
     * Mark the variant as sold out.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['in_stock' => false]);
    }
}
