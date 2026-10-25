<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /**
     * How many customers the list shows at a time.
     */
    private const int CUSTOMERS_PER_PAGE = 20;

    /**
     * How many orders a customer's page shows at a time.
     */
    private const int ORDERS_PER_PAGE = 15;

    /**
     * Everyone the shop has sold to, most recently added first, with what the shop knows
     * about their trade: how many orders, what they are worth, and what is still owed.
     *
     * The number is matched on its digits, so any way of writing it finds the row, and a
     * name finds the rest.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $digits = Customer::normalizePhone($search);

        $customers = Customer::query()
            ->withCount('orders')
            ->withSum('orders as lifetime_spend', 'total')
            ->withMax('orders as last_order_at', 'created_at')
            ->addSelect([
                // What is still owed across the orders that exist: each order's shortfall,
                // never below zero, so an overpaid order cannot cancel out an unpaid one.
                'outstanding_due' => Order::query()
                    ->selectRaw('coalesce(sum(case when total > paid then total - paid else 0 end), 0)')
                    ->whereColumn('orders.customer_id', 'customers.id'),
            ])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->when($digits !== '', fn (Builder $inner) => $inner->orWhere('phone', 'like', "%{$digits}%")),
            ))
            ->orderByDesc('id')
            ->paginate(self::CUSTOMERS_PER_PAGE)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    /**
     * One customer: who they are, where their orders go, and every order they have placed.
     * Read-only — the number is the identity, and each order keeps its own copy of the
     * name and address, so there is nothing here a typo could quietly rewrite.
     */
    public function show(Customer $customer): View
    {
        $orders = $customer->orders()
            ->with('items')
            ->paginate(self::ORDERS_PER_PAGE)
            ->withQueryString();

        $totals = Order::query()
            ->where('customer_id', $customer->getKey())
            ->selectRaw('count(*) as orders')
            ->selectRaw('coalesce(sum(total), 0) as spend')
            ->selectRaw('coalesce(sum(case when total > paid then total - paid else 0 end), 0) as due')
            ->selectRaw('max(created_at) as last_order_at')
            ->first();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'addresses' => $customer->previousAddresses(),
            'ordersCount' => (int) ($totals->orders ?? 0),
            'lifetimeSpend' => (float) ($totals->spend ?? 0),
            'outstandingDue' => (float) ($totals->due ?? 0),
            'lastOrderAt' => $totals?->last_order_at === null
                ? null
                : Carbon::parse($totals->last_order_at),
        ]);
    }
}
