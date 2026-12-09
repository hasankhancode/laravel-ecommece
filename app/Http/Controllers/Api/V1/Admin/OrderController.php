<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Order\StoreOrderCommentRequest;
use App\Http\Requests\Admin\Order\StoreOrderRequest;
use App\Http\Requests\Admin\Order\UpdateOrderStatusRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends ApiController
{
    use SerializesAdminData;

    public function __construct(private readonly OrderService $orderService) {}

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
        $counts = $this->orderService->statusCounts();

        return $this->ok([
            'statuses' => collect(Order::statuses())->map(fn (string $status): array => [
                'value' => $status,
                'label' => Str::headline($status),
                'count' => (int) ($counts[$status] ?? 0),
            ])->values()->all(),
            'total' => (int) array_sum($counts),
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $this->orderService->changeStatus(
            $order,
            (string) $request->validated('status'),
            $request->user()?->getKey(),
        );

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    public function comment(StoreOrderCommentRequest $request, Order $order): JsonResponse
    {
        $this->orderService->addComment(
            $order,
            (string) $request->validated('comment'),
            $request->user()?->name,
            ' • ',
        );

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->saveOrder(
            $this->orderPayload($request),
            $request->user()?->getKey(),
        );

        return $this->ok(
            $this->orderData($order->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])),
            ['created' => true],
        );
    }

    public function update(StoreOrderRequest $request, Order $order): JsonResponse
    {
        $this->orderService->saveOrder(
            $this->orderPayload($request),
            $request->user()?->getKey(),
            $order,
        );

        return $this->ok($this->orderData($order->refresh()->load(['customer', 'items', 'statusHistories.admin', 'shipment.courier'])));
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(StoreOrderRequest $request): array
    {
        return [
            ...$request->safe()->only(['name', 'phone', 'address', 'status', 'note']),
            'delivery_charge' => $request->input('delivery_charge') ?? 0,
            'discount_type' => $request->input('discount_type'),
            'discount_value' => $request->input('discount_value') ?? 0,
            'paid' => $request->input('paid') ?? 0,
            'items' => (array) $request->input('items', []),
        ];
    }
}
