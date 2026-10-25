<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'category_id' => null,
            'name' => Str::headline($name),
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'sku' => strtoupper(Str::random(3)).'-'.fake()->unique()->numberBetween(1000, 999999),
            'short_description' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'original_price' => fake()->randomFloat(2, 100, 5000),
            'discount_type' => Product::DISCOUNT_NONE,
            'discount_value' => 0,
            'in_stock' => true,
            'free_delivery' => fake()->boolean(30),
            'published' => true,
            'keywords' => implode(', ', fake()->words(4)),
        ];
    }

    /**
     * Take the given percentage off the original price.
     */
    public function percentOff(float $percent): static
    {
        return $this->state(fn (): array => [
            'discount_type' => Product::DISCOUNT_PERCENT,
            'discount_value' => $percent,
        ]);
    }

    /**
     * Take the given amount off the original price.
     */
    public function amountOff(float $amount): static
    {
        return $this->state(fn (): array => [
            'discount_type' => Product::DISCOUNT_AMOUNT,
            'discount_value' => $amount,
        ]);
    }

    /**
     * Keep the product off the storefront.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => ['published' => false]);
    }

    /**
     * Mark the product as sold out.
     */
    public function outOfStock(): static
    {
        return $this->state(fn (): array => ['in_stock' => false]);
    }
}
