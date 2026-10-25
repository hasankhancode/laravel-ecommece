<?php

namespace App\Http\Controllers\Frontend;

use App\Frontend\Cart;
use App\Frontend\Checkout;
use App\Frontend\OrderToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreCheckoutRequest;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Security\Recaptcha;
use App\Tracking\TrackingManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly Cart $cart,
        private readonly Checkout $checkout,
        private readonly TrackingManager $tracking,
    ) {}

    public function index(): View|RedirectResponse
    {
        if ($this->cart->lines()->isEmpty()) {
            return redirect()->route('frontend.search')->with('status', __('Your bag is empty.'));
        }

        $areas = $this->areas();
        $area = $this->area($areas, old('delivery_area_id'));
        $customer = auth('customer')->user();
        $phone = old('phone', $customer?->phone);

        $event = $this->tracking->initiateCheckout($this->cart->lines(), $customer);
        $this->tracking->queue($event);
        view()->share('trackingEvents', [$event->toBrowser()]);

        return view('frontend.checkout', [
            'areas' => $areas,
            'area' => $area,
            'customer' => $customer,
            'summary' => $this->checkout->summary($area, is_string($phone) ? $phone : null),
            'recaptchaSiteKey' => app(Recaptcha::class)->siteKey(),
        ]);
    }

    /**
     * The summary alone, asked for when the area changes and when a coupon is applied or
     * removed. The same partial the first page render used is the answer.
     */
    public function summary(Request $request): JsonResponse
    {
        $area = $this->area($this->areas(), $request->input('delivery_area_id'));
        $phone = $request->input('phone');

        return response()->json([
            'html' => $this->summaryHtml($area, is_string($phone) ? $phone : null),
        ]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:64'],
            'delivery_area_id' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $this->checkout->remember($validated['coupon_code']);

        $area = $this->area($this->areas(), $validated['delivery_area_id'] ?? null);

        return response()->json([
            'html' => $this->summaryHtml($area, $validated['phone'] ?? null),
        ]);
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $this->checkout->remember(null);

        $area = $this->area($this->areas(), $request->input('delivery_area_id'));
        $phone = $request->input('phone');

        return response()->json([
            'html' => $this->summaryHtml($area, is_string($phone) ? $phone : null),
        ]);
    }

    public function store(StoreCheckoutRequest $request, Recaptcha $recaptcha): RedirectResponse
    {
        if ($this->cart->lines()->isEmpty()) {
            return redirect()->route('frontend.search')->with('status', __('Your bag is empty.'));
        }

        if (! $recaptcha->verify($request->input('g-recaptcha-response'), $request->ip(), 'checkout')) {
            throw ValidationException::withMessages([
                'g-recaptcha-response' => __('The security check could not verify this order. Please try again.'),
            ]);
        }

        $this->checkout->remember($request->input('coupon_code'));

        $area = DeliveryArea::query()
            ->where('status', DeliveryArea::STATUS_ACTIVE)
            ->findOrFail($request->integer('delivery_area_id'));

        $order = $this->checkout->place($this->checkoutData($request), $area);

        $event = $this->tracking->purchase($order);
        $this->tracking->queue($event);
        $request->session()->flash('tracking_purchase', $order->getKey());

        return redirect()
            ->route('frontend.order.received', OrderToken::for($order))
            ->with('status', __('Your order has been placed.'));
    }

    /**
     * The signed-in account owns the phone; the field is read-only but a crafted request
     * must not attach the order to another number.
     *
     * @return array{name: string, phone: string, address: string, note: string|null}
     */
    private function checkoutData(StoreCheckoutRequest $request): array
    {
        $data = $request->safe()->only(['name', 'phone', 'address', 'note']);
        $customer = auth('customer')->user();

        if ($customer !== null) {
            $data['phone'] = $customer->phone;
        }

        return [
            'name' => (string) $data['name'],
            'phone' => (string) $data['phone'],
            'address' => (string) $data['address'],
            'note' => $data['note'] ?? null,
        ];
    }

    public function received(string $token): View
    {
        $id = OrderToken::orderId($token);

        abort_if($id === null, 404);

        $order = Order::query()->with('items')->findOrFail($id);

        if ((int) session('tracking_purchase') === (int) $order->getKey()) {
            session()->forget('tracking_purchase');
            $event = $this->tracking->purchase($order);
            view()->share('trackingEvents', [$event->toBrowser()]);
        }

        return view('frontend.order-received', ['order' => $order]);
    }

    /**
     * @return Collection<int, DeliveryArea>
     */
    private function areas(): Collection
    {
        return DeliveryArea::query()
            ->where('status', DeliveryArea::STATUS_ACTIVE)
            ->ordered()
            ->get();
    }

    /**
     * @param  Collection<int, DeliveryArea>  $areas
     */
    private function area(Collection $areas, mixed $id): ?DeliveryArea
    {
        $id = (int) $id;

        return $id > 0 ? $areas->firstWhere('id', $id) : null;
    }

    private function summaryHtml(?DeliveryArea $area, ?string $phone): string
    {
        return view('frontend._checkout-summary', [
            'summary' => $this->checkout->summary($area, $phone),
            'area' => $area,
        ])->render();
    }
}
