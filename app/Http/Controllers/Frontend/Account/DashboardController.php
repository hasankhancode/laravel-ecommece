<?php

namespace App\Http\Controllers\Frontend\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * What the customer has bought, how those orders ended, and the last few to open.
     */
    public function __invoke(Request $request): View
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        $counts = Order::query()
            ->where('customer_id', $customer->getKey())
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('frontend.account.dashboard', [
            'customer' => $customer,
            'total' => $counts->sum(),
            'counts' => $counts,
            'recent' => Order::query()
                ->where('customer_id', $customer->getKey())
                ->withCount('items')
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }
}
