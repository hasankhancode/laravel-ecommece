<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
}
