<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The money is left out on purpose: `subtotal` and `total` are derived from the
     * items on save, so a factory states the lines it wants and the order works out
     * what they come to.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'admin_id' => null,
            'name' => fake()->name(),
            'phone' => Customer::normalizePhone(fake()->unique()->numerify('017########')),
            'address' => fake()->address(),
            'status' => Order::STATUS_NEW,
            'delivery_charge' => fake()->randomElement([0, 60, 80, 100]),
            'discount_type' => Order::DISCOUNT_NONE,
            'discount_value' => 0,
            'paid' => 0,
            'printed' => false,
            'note' => null,
            'comments' => null,
        ];
    }

    /**
     * Put the order in one of the statuses the shop moves through.
     */
    public function status(string $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }

    /**
     * Mark the order as settled in full.
     */
    public function paid(): static
    {
        return $this->state(fn (): array => ['paid' => 0])
            ->afterCreating(function (Order $order): void {
                $order->update(['paid' => $order->total]);
            });
    }

    /**
     * Mark the order as already printed.
     */
    public function printed(): static
    {
        return $this->state(fn (): array => ['printed' => true]);
    }

    /**
     * Give the order lines to hold, then let it work out what they come to.
     */
    public function withItems(int $count = 1): static
    {
        return $this->afterCreating(function (Order $order) use ($count): void {
            OrderItem::factory()
                ->count($count)
                ->create(['order_id' => $order->getKey()]);

            $order->refreshTotals();
        });
    }
}
