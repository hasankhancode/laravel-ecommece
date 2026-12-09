<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    /**
     * The customer's own order list, narrowed by a status tab.
     */
    public function index(Request $request): View
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $status = $request->query('status');

        if (! is_string($status) || ! in_array($status, Order::statuses(), true)) {
            $status = null;
        }

        $base = Order::query()->where('customer_id', $customer->getKey());

        $counts = (clone $base)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('frontend.account.orders', [
            'orders' => $base
                ->when($status !== null, fn ($query) => $query->where('status', $status))
                ->withCount('items')
                ->latest('id')
                ->paginate(10)
                ->withQueryString(),
            'status' => $status,
            'counts' => $counts,
            'total' => $counts->sum(),
        ]);
    }

    /**
     * One order, only for the customer who owns it.
     */
    public function show(Request $request, Order $order): View
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        abort_unless(Gate::forUser($customer)->allows('view', $order), 404);

        $order->load(['items', 'statusHistories', 'shipment.courier']);

        $discount = max(
            (float) $order->subtotal + (float) $order->delivery_charge - (float) $order->total,
            0,
        );

        return view('frontend.account.order', [
            'order' => $order,
            'discount' => $discount,
        ]);
    }
}
