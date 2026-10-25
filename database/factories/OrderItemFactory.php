<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * A line keeps its own name, sku and price, so none of it is read back off the
     * product: what was sold is written down on the line itself.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = fake()->randomFloat(2, 100, 5000);
        $quantity = fake()->numberBetween(1, 5);

        return [
            'order_id' => Order::factory(),
            'product_id' => null,
            'variant_id' => null,
            'name' => Str::headline(fake()->words(2, true)),
            'variant_name' => null,
            'sku' => strtoupper(Str::random(3)).'-'.fake()->unique()->numberBetween(1000, 999999),
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'total' => number_format($unitPrice * $quantity, 2, '.', ''),
        ];
    }

    /**
     * Sell the given product, at its own price rather than a made up one.
     */
    public function forProduct(Product $product): static
    {
        return $this->state(fn (): array => [
            'product_id' => $product->getKey(),
            'name' => $product->name,
            'sku' => $product->sku,
            'unit_price' => $product->price,
        ]);
    }

    /**
     * Sell one variant of a product, at the variant's selling price.
     */
    public function forVariant(ProductVariant $variant): static
    {
        return $this->state(fn (): array => [
            'product_id' => $variant->product_id,
            'variant_id' => $variant->getKey(),
            'name' => $variant->product->name,
            'variant_name' => $variant->label(),
            'sku' => $variant->sku,
            'unit_price' => $variant->sellingPrice(),
        ]);
    }
}
