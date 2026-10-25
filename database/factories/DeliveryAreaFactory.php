<?php

namespace Database\Factories;

use App\Models\DeliveryArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryArea>
 */
class DeliveryAreaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->city(),
            'charge' => fake()->numberBetween(40, 200),
            'description' => fake()->optional()->sentence(),
            'sort_order' => fake()->numberBetween(0, 20),
            'status' => DeliveryArea::STATUS_ACTIVE,
        ];
    }

    /**
     * Hold the area back from the run.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => DeliveryArea::STATUS_INACTIVE]);
    }

    /**
     * Put the area at a chosen place in the run.
     */
    public function sorted(int $sortOrder): static
    {
        return $this->state(fn (): array => ['sort_order' => $sortOrder]);
    }
}
