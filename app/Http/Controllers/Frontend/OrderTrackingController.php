<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderTrackingController extends Controller
{
    /**
     * The tracking form. Nothing is looked up until the customer sends both keys.
     */
    public function index(): View
    {
        return view('frontend.track-order');
    }

    /**
     * One order, opened by its invoice number and the phone used at checkout. A miss
     * always reads the same, so the form cannot be used to find out which invoices or
     * numbers exist.
     */
    public function track(Request $request): View
    {
        $validated = $request->validate([
            'invoice' => ['required', 'string', 'max:32'],
            'phone' => ['required', 'string', 'max:32'],
        ]);

        $id = $this->invoiceId($validated['invoice']);
        $phone = Customer::normalizePhone($validated['phone']);

        $order = $id === null || $phone === ''
            ? null
            : Order::query()
                ->with(['items', 'statusHistories', 'shipment.courier'])
                ->whereKey($id)
                ->where('phone', $phone)
                ->first();

        if ($order === null) {
            return view('frontend.track-order', [
                'error' => __('We could not find an order with those details.'),
                'invoice' => $validated['invoice'],
                'phone' => $validated['phone'],
            ]);
        }

        return view('frontend.track-order', [
            'order' => $order,
            'invoice' => $validated['invoice'],
            'phone' => $validated['phone'],
        ]);
    }

    /**
     * The invoice number is the zero-padded order id shown on the thank-you page. A
     * leading #, spaces, and the padding are all typing style, not identity.
     */
    private function invoiceId(string $invoice): ?int
    {
        $digits = preg_replace('/\D+/', '', $invoice) ?? '';
        $digits = ltrim($digits, '0');

        if ($digits === '' || strlen($digits) > 18) {
            return null;
        }

        return (int) $digits;
    }
}
