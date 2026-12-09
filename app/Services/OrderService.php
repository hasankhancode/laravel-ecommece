<?php

namespace App\Services;

use App\Couriers\ShipmentBooker;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderShipment;
use App\Models\Product;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Create or update an order, its line items, and its status history inside a transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveOrder(array $data, ?int $adminId, ?Order $order = null): Order
    {
        return DB::transaction(function () use ($data, $adminId, $order): Order {
            $customer = Customer::findByPhone((string) $data['phone'])
                ?? Customer::query()->create([
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                ]);

            $attributes = [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'status' => $data['status'],
                'note' => $data['note'] ?? null,
                'customer_id' => $customer->getKey(),
                'delivery_charge' => $data['delivery_charge'] ?? 0,
                'discount_type' => $data['discount_type'] ?? Order::DISCOUNT_NONE,
                'discount_value' => $data['discount_value'] ?? 0,
                'paid' => $data['paid'] ?? 0,
            ];

            $previousStatus = $order?->status;
            $created = $order === null;

            if ($created) {
                $order = Order::query()->create([...$attributes, 'admin_id' => $adminId]);
            } else {
                $order->update($attributes);
            }

            $lines = $this->resolveLines((array) ($data['items'] ?? []), $created ? null : $order);

            $order->items()->delete();

            foreach ($lines as $line) {
                $order->items()->create(Arr::except($line, 'id'));
            }

            $order->refreshTotals();

            if ($created) {
                $order->statusHistories()->create([
                    'admin_id' => $adminId,
                    'from_status' => null,
                    'to_status' => $order->status,
                ]);
            } elseif ($order->status !== $previousStatus) {
                $order->statusHistories()->create([
                    'admin_id' => $adminId,
                    'from_status' => $previousStatus,
                    'to_status' => $order->status,
                ]);
            }

            return $order;
        });
    }

    /**
     * Move a single order to a new status and record the transition.
     */
    public function changeStatus(Order $order, string $status, ?int $adminId): bool
    {
        if ($status === $order->status) {
            return false;
        }

        return DB::transaction(function () use ($order, $status, $adminId): bool {
            $previous = $order->status;

            $order->update(['status' => $status]);

            $order->statusHistories()->create([
                'admin_id' => $adminId,
                'from_status' => $previous,
                'to_status' => $order->status,
            ]);

            return true;
        });
    }

    /**
     * Move multiple orders to one status and record each transition.
     *
     * @param  list<int|string>  $ids
     */
    public function bulkStatus(array $ids, string $status, ?int $adminId): int
    {
        return DB::transaction(function () use ($ids, $status, $adminId): int {
            $orders = Order::query()
                ->whereIn('id', $ids)
                ->where('status', '!=', $status)
                ->get();

            foreach ($orders as $order) {
                $previous = $order->status;

                $order->update(['status' => $status]);

                $order->statusHistories()->create([
                    'admin_id' => $adminId,
                    'from_status' => $previous,
                    'to_status' => $status,
                ]);
            }

            return $orders->count();
        });
    }

    /**
     * Soft-delete multiple orders in one transaction.
     *
     * @param  list<int|string>  $ids
     */
    public function bulkDelete(array $ids): int
    {
        return DB::transaction(fn (): int => Order::query()->whereIn('id', $ids)->delete());
    }

    /**
     * Append a stamped comment line to an order.
     */
    public function addComment(Order $order, string $comment, ?string $authorName, string $separator = ' · '): Order
    {
        $line = implode($separator, array_filter([
            $authorName,
            now()->format('d M Y H:i'),
            trim($comment),
        ]));

        $order->update([
            'comments' => trim(((string) $order->comments)."\n".$line),
        ]);

        return $order;
    }

    /**
     * Book an order with the selected courier when eligible.
     *
     * @param  array{city?: int|null, zone?: int|null, area?: int|null}  $location
     */
    public function bookShipment(Order $order, ?int $courierId, array $location, ?string $trackingId = null): ?OrderShipment
    {
        if (! in_array($order->status, [Order::STATUS_CONFIRMED, Order::STATUS_SHIPPED], true)) {
            return null;
        }

        if ($courierId === null || $courierId <= 0) {
            return null;
        }

        $courier = Courier::query()->find($courierId);

        if ($courier === null) {
            return null;
        }

        $shipment = $order->shipment()->first();

        if ($shipment?->isBooked()) {
            return $shipment;
        }

        return app(ShipmentBooker::class)->book($order, $courier, $location, $trackingId);
    }

    /**
     * Count orders grouped by status.
     *
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        return Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();
    }

    /**
     * Resolve incoming order line items against catalog prices or stored order lines.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return array<int|string, array<string, mixed>>
     */
    public function resolveLines(array $rows, ?Order $order = null): array
    {
        if ($rows === []) {
            return [];
        }

        $products = Product::query()
            ->with('variants')
            ->whereKey(collect($rows)->pluck('product_id')->filter()->all())
            ->get()
            ->keyBy('id');

        $stored = $order === null
            ? collect()
            : $order->items->keyBy(fn (OrderItem $item): int => $item->getKey());

        $resolved = [];

        foreach ($rows as $index => $row) {
            $product = $products->get((int) ($row['product_id'] ?? 0));

            if ($product !== null) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $variant = $variantId === 0
                    ? null
                    : $product->variants->firstWhere('id', $variantId);

                if ($variantId !== 0 && $variant === null) {
                    continue;
                }

                $unitPrice = $variant?->sellingPrice() ?? $product->price;
                $quantity = max((int) ($row['quantity'] ?? 1), 1);

                $resolved[$index] = [
                    'product_id' => $product->getKey(),
                    'variant_id' => $variant?->getKey(),
                    'name' => $product->name,
                    'variant_name' => $variant?->label(),
                    'sku' => $variant?->sku ?? $product->sku,
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'total' => $this->lineTotal($unitPrice, $quantity),
                ];

                continue;
            }

            $line = $stored->get((int) ($row['id'] ?? 0));

            if ($line === null) {
                continue;
            }

            $quantity = max((int) ($row['quantity'] ?? 1), 1);

            $resolved[$index] = [
                'id' => $line->getKey(),
                'product_id' => $line->product_id,
                'variant_id' => $line->variant_id,
                'name' => $line->name,
                'variant_name' => $line->variant_name,
                'sku' => $line->sku,
                'unit_price' => $line->unit_price,
                'quantity' => $quantity,
                'total' => $this->lineTotal((string) $line->unit_price, $quantity),
            ];
        }

        return $resolved;
    }

    private function lineTotal(string $unitPrice, int $quantity): string
    {
        return number_format((int) round((float) $unitPrice * 100) * $quantity / 100, 2, '.', '');
    }
}
