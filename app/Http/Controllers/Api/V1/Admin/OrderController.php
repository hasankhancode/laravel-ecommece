<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Order\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends ApiController
{
    use SerializesAdminData;

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('search', ''));
        $from = $request->query('from');
        $to = $request->query('to');
        $sort = $request->query('sort') === 'asc' ? 'asc' : 'desc';
        $perPage = min(max($request->integer('per_page', 20), 10), 100);

        $orders = Order::query()
            ->with(['customer', 'items.product.images', 'shipment.courier'])
            ->withCount('items')
            ->when(in_array($status, Order::statuses(), true), fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $group) use ($search): void {
                $group->where('name', 'like', "%{$search}%");

                $digits = Customer::normalizePhone($search);

                if ($digits !== '') {
                    $group->orWhere('phone', 'like', "%{$digits}%");
                }
            }))
            ->when($from, fn (Builder $query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->whereDate('created_at', '<=', $to))
            ->orderBy('created_at', $sort)
            ->orderBy('id', $sort)
            ->paginate($perPage)
            ->withQueryString();

        return $this->page($orders, fn (Order $order): array => $this->orderData($order) + [
            'items_count' => (int) $order->items_count,
            'latest_comment' => $order->latestComment(),
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load([
            'customer',
            'items.product.images',
            'items.variant',
            'statusHistories.admin',
            'shipment.courier',
        ]);

        return $this->ok($this->orderData($order));
    }

    public function statuses(): JsonResponse
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return $this->ok([
            'statuses' => collect(Order::statuses())->map(fn (string $status): array => [
                'value' => $status,
                'label' => Str::headline($status),
                'count' => (int) ($counts[$status] ?? 0),
            ])->values()->all(),
            'total' => (int) $counts->sum(),
        ]);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::statuses())],
        ]);

        if ($data['status'] !== $order->status) {
            $previous = $order->status;

            $order->update(['status' => $data['status']]);

            $order->statusHistories()->create([
                'admin_id' => $request->user()?->getKey(),
                'from_status' => $previous,
                'to_status' => $order->status,
            ]);
        }

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    public function comment(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate([
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $line = implode(' • ', array_filter([
            $request->user()?->name,
            now()->format('d M Y H:i'),
            trim($data['comment']),
        ]));

        $order->update([
            'comments' => trim(((string) $order->comments)."\n".$line),
        ]);

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(fn (): Order => $this->write($request));

        return $this->ok(
            $this->orderData($order->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])),
            ['created' => true],
        );
    }

    public function update(StoreOrderRequest $request, Order $order): JsonResponse
    {
        DB::transaction(function () use ($request, $order): void {
            $previous = $order->status;

            $this->write($request, $order);

            if ($order->status !== $previous) {
                $order->statusHistories()->create([
                    'admin_id' => $request->user()?->getKey(),
                    'from_status' => $previous,
                    'to_status' => $order->status,
                ]);
            }
        });

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    private function write(StoreOrderRequest $request, ?Order $order = null): Order
    {
        $customer = Customer::findByPhone($request->string('phone')->value())
            ?? Customer::query()->create([
                'name' => $request->string('name')->value(),
                'phone' => $request->string('phone')->value(),
            ]);

        $attributes = [
            ...$request->safe()->only(['name', 'phone', 'address', 'status', 'note']),
            'customer_id' => $customer->getKey(),
            'delivery_charge' => $request->input('delivery_charge') ?? 0,
            'discount_type' => $request->input('discount_type'),
            'discount_value' => $request->input('discount_value') ?? 0,
            'paid' => $request->input('paid') ?? 0,
        ];

        $created = $order === null;

        if ($created) {
            $order = Order::query()->create([
                ...$attributes,
                'admin_id' => $request->user()?->getKey(),
            ]);
        } else {
            $order->update($attributes);
        }

        $lines = $this->resolveLines((array) $request->input('items', []), $order);

        $order->items()->delete();

        foreach ($lines as $line) {
            $order->items()->create(Arr::except($line, 'id'));
        }

        $order->refreshTotals();

        if ($created) {
            $order->statusHistories()->create([
                'admin_id' => $request->user()?->getKey(),
                'from_status' => null,
                'to_status' => $order->status,
            ]);
        }

        return $order;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function resolveLines(array $rows, ?Order $order = null): array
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
            : $order->items->keyBy(fn ($item): int => $item->getKey());

        $resolved = [];

        foreach ($rows as $index => $row) {
            $product = $products->get((int) ($row['product_id'] ?? 0));

            if ($product !== null) {
                $variantId = (int) ($row['variant_id'] ?? 0);
                $variant = $variantId === 0 ? null : $product->variants->firstWhere('id', $variantId);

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
