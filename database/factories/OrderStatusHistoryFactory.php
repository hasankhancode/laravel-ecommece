<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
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
            'admin_id' => null,
            'from_status' => null,
            'to_status' => Order::STATUS_NEW,
        ];
    }

    /**
     * A step from one status to another.
     */
    public function moved(string $from, string $to): static
    {
        return $this->state(fn (): array => [
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }
}
