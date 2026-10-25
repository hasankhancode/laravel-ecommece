<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerLookupController extends Controller
{
    /**
     * What the console already knows about a phone number, for the order form: the name
     * on the account, how many orders they have placed, when the last one was, and the
     * addresses they were delivered to.
     *
     * A number nobody holds is not an error: the form writes a new customer from it.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $customer = Customer::findByPhone($request->query('phone'));

        if ($customer === null) {
            return response()->json([
                'found' => false,
                'name' => null,
                'order_count' => 0,
                'last_order_at' => null,
                'addresses' => [],
            ]);
        }

        return response()->json([
            'found' => true,
            'name' => $customer->name,
            'order_count' => $customer->orderCount(),
            'last_order_at' => $customer->lastOrderAt()?->toIso8601String(),
            'addresses' => $customer->previousAddresses()->all(),
        ]);
    }
}
