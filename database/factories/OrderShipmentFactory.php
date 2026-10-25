<?php

namespace Database\Factories;

use App\Models\Courier;
use App\Models\Order;
use App\Models\OrderShipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderShipment>
 */
class OrderShipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'courier_id' => Courier::factory(),
            'city_id' => 1,
            'zone_id' => 298,
            'tracking_id' => fake()->numerify('##########'),
            'courier_status' => 'Pending',
            'delivery_fee' => 80,
            'state' => OrderShipment::STATE_CREATED,
            'submitted_at' => now(),
        ];
    }

    /**
     * A booking the courier refused.
     */
    public function failed(): static
    {
        return $this->state(fn (): array => [
            'state' => OrderShipment::STATE_FAILED,
            'tracking_id' => null,
            'last_error' => 'The recipient phone must be 11 characters.',
        ]);
    }

    /**
     * A booking that was sent and never answered.
     */
    public function unknown(): static
    {
        return $this->state(fn (): array => [
            'state' => OrderShipment::STATE_UNKNOWN,
            'tracking_id' => null,
            'last_error' => 'The request timed out.',
        ]);
    }
}
