<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends ApiController
{
    use SerializesAdminData;

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $digits = Customer::normalizePhone($search);

        $customers = Customer::query()
            ->withCount('orders')
            ->withSum('orders as lifetime_spend', 'total')
            ->withMax('orders as last_order_at', 'created_at')
            ->addSelect([
                'outstanding_due' => Order::query()
                    ->selectRaw('coalesce(sum(case when total > paid then total - paid else 0 end), 0)')
                    ->whereColumn('orders.customer_id', 'customers.id'),
            ])
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $group) use ($search, $digits): void {
                $group->where('name', 'like', "%{$search}%")
                    ->when($digits !== '', fn (Builder $inner) => $inner->orWhere('phone', 'like', "%{$digits}%"));
            }))
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 20), 10), 100));

        return $this->page($customers, fn (Customer $customer): array => $this->customerData($customer));
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $orders = $customer->orders()
            ->with(['items'])
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 5), 50));

        $totals = Order::query()
            ->where('customer_id', $customer->getKey())
            ->selectRaw('count(*) as orders')
            ->selectRaw('coalesce(sum(total), 0) as spend')
            ->selectRaw('coalesce(sum(case when total > paid then total - paid else 0 end), 0) as due')
            ->selectRaw('max(created_at) as last_order_at')
            ->first();

        return $this->ok([
            'customer' => $this->customerData($customer),
            'stats' => [
                'orders' => (int) ($totals->orders ?? 0),
                'lifetime_spend' => (float) ($totals->spend ?? 0),
                'outstanding_due' => (float) ($totals->due ?? 0),
                'last_order_at' => $totals?->last_order_at,
            ],
            'addresses' => $customer->previousAddresses(),
            'orders' => $orders->getCollection()->map(fn (Order $order): array => $this->orderData($order))->values()->all(),
            'orders_meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }
}
