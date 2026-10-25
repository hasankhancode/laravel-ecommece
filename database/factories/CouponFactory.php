<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(Str::random(8)),
            'name' => Str::headline(fake()->words(2, true)),
            'description' => fake()->optional()->sentence(),
            'discount_type' => Coupon::DISCOUNT_PERCENTAGE,
            'discount_value' => fake()->numberBetween(5, 50),
            'max_discount' => null,
            'min_order_value' => null,
            'scope' => Coupon::SCOPE_ALL,
            'usage_limit' => null,
            'per_user_limit' => null,
            'used_count' => 0,
            'starts_at' => null,
            'ends_at' => null,
            'status' => Coupon::STATUS_ACTIVE,
        ];
    }

    /**
     * A percentage coupon, with a cap.
     */
    public function percentage(int $percent = 10, ?float $max = null): static
    {
        return $this->state(fn (): array => [
            'discount_type' => Coupon::DISCOUNT_PERCENTAGE,
            'discount_value' => $percent,
            'max_discount' => $max,
        ]);
    }

    /**
     * A flat amount off.
     */
    public function flat(float $amount = 100): static
    {
        return $this->state(fn (): array => [
            'discount_type' => Coupon::DISCOUNT_FLAT,
            'discount_value' => $amount,
            'max_discount' => null,
        ]);
    }

    /**
     * A coupon that only waives the delivery charge.
     */
    public function freeDelivery(): static
    {
        return $this->state(fn (): array => [
            'discount_type' => Coupon::DISCOUNT_FREE_DELIVERY,
            'discount_value' => null,
            'max_discount' => null,
        ]);
    }

    /**
     * A coupon whose window has closed.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->subDay(),
        ]);
    }

    /**
     * A coupon that is switched off.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => Coupon::STATUS_INACTIVE]);
    }
}
