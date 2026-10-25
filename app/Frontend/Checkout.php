<?php

namespace App\Frontend;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;

/**
 * The checkout arithmetic and the one write that turns a bag into an order.
 *
 * Coupons are checked here, never trusted from the browser: the code lives in the
 * session, and every total is worked out again from the catalog on each request.
 */
final class Checkout
{
    private const string SESSION_COUPON = 'frontend.checkout.coupon';

    public function __construct(private readonly Cart $cart) {}

    public function rememberedCode(): ?string
    {
        $code = Session::get(self::SESSION_COUPON);

        return is_string($code) && $code !== '' ? $code : null;
    }

    public function remember(?string $code): void
    {
        $code = $code === null ? '' : mb_strtoupper(trim($code));

        if ($code === '') {
            Session::forget(self::SESSION_COUPON);

            return;
        }

        Session::put(self::SESSION_COUPON, $code);
    }

    /**
     * Everything the summary prints, recalculated from the bag and the catalog.
     *
     * @return array{
     *     subtotal: float,
     *     delivery: float,
     *     discount: float,
     *     total: float,
     *     coupon: Coupon|null,
     *     coupon_error: string|null,
     *     free_delivery: bool,
     *     code: string|null
     * }
     */
    public function summary(?DeliveryArea $area = null, ?string $phone = null): array
    {
        $subtotal = $this->cart->subtotal();
        $code = $this->rememberedCode();
        $coupon = null;
        $couponError = null;
        $discount = 0.0;
        $freeDelivery = false;

        if ($code !== null) {
            $coupon = Coupon::query()->usable()->whereRaw('UPPER(code) = ?', [$code])->first();

            if ($coupon === null) {
                $couponError = __('This coupon is not available.');
            } else {
                [$discount, $freeDelivery, $couponError] = $this->evaluate($coupon, $subtotal, $phone);
            }
        }

        $delivery = $area === null ? 0.0 : round((float) $area->charge, 2);

        if ($freeDelivery) {
            $delivery = 0.0;
        }

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'discount' => $discount,
            'total' => round(max($subtotal + $delivery - $discount, 0), 2),
            'coupon' => $couponError === null ? $coupon : null,
            'coupon_error' => $couponError,
            'free_delivery' => $freeDelivery,
            'code' => $code,
        ];
    }

    /**
     * Write the order from the current bag and clear it. Coupon limits are checked once
     * more inside the transaction, so two tabs cannot both spend the last use.
     *
     * @param  array{name: string, phone: string, address: string, note?: string|null}  $data
     */
    public function place(array $data, DeliveryArea $area): Order
    {
        return DB::transaction(function () use ($data, $area): Order {
            $phone = Customer::normalizePhone($data['phone']);
            $summary = $this->summary($area, $phone);

            if ($summary['coupon_error'] !== null) {
                throw ValidationException::withMessages(['coupon_code' => $summary['coupon_error']]);
            }

            $coupon = $summary['coupon'];

            if ($coupon !== null) {
                $locked = Coupon::query()->lockForUpdate()->find($coupon->getKey());

                if ($locked === null || ! $locked->isUsable()) {
                    throw ValidationException::withMessages([
                        'coupon_code' => __('This coupon is not available.'),
                    ]);
                }

                $coupon = $locked;
            }

            $customer = Customer::findByPhone($phone) ?? Customer::query()->create([
                'name' => $data['name'],
                'phone' => $phone,
            ]);

            $order = Order::query()->create([
                'customer_id' => $customer->getKey(),
                'coupon_id' => $coupon?->getKey(),
                'name' => $data['name'],
                'phone' => $phone,
                'address' => $data['address'],
                'note' => $data['note'] ?? null,
                'status' => Order::STATUS_NEW,
                'payment_method' => 'cod',
                'delivery_charge' => $summary['delivery'],
                'discount_type' => $summary['discount'] > 0 ? Order::DISCOUNT_AMOUNT : Order::DISCOUNT_NONE,
                'discount_value' => $summary['discount'],
            ]);

            foreach ($this->cart->lines() as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $variant = $line['variant'];

                $order->items()->create([
                    'product_id' => $product->getKey(),
                    'variant_id' => $variant?->getKey(),
                    'name' => $product->name,
                    'variant_name' => $variant?->label(),
                    'sku' => $variant?->sku ?? $product->sku,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'total' => $line['total'],
                ]);
            }

            $order->refreshTotals();

            $order->statusHistories()->create([
                'admin_id' => null,
                'from_status' => null,
                'to_status' => $order->status,
            ]);

            $coupon?->increment('used_count');

            $this->cart->clear();
            $this->remember(null);

            return $order;
        });
    }

    /**
     * What one coupon is worth against the current bag, or why it is not.
     *
     * @return array{0: float, 1: bool, 2: string|null} discount, free delivery, error
     */
    private function evaluate(Coupon $coupon, float $subtotal, ?string $phone): array
    {
        if ($coupon->min_order_value !== null && $subtotal < (float) $coupon->min_order_value) {
            return [0.0, false, __('This coupon needs a minimum order of :amount.', [
                'amount' => '৳'.number_format((float) $coupon->min_order_value, fmod((float) $coupon->min_order_value, 1.0) === 0.0 ? 0 : 2),
            ])];
        }

        if ($phone !== null && $coupon->per_user_limit !== null && $this->usesBy($coupon, $phone) >= $coupon->per_user_limit) {
            return [0.0, false, __('You have already used this coupon.')];
        }

        $eligible = $this->eligibleSubtotal($coupon);

        if ($eligible <= 0) {
            return [0.0, false, __('This coupon does not apply to the items in your bag.')];
        }

        return match ($coupon->discount_type) {
            Coupon::DISCOUNT_FREE_DELIVERY => [0.0, true, null],
            Coupon::DISCOUNT_PERCENTAGE => [
                $this->percentageDiscount($coupon, $eligible),
                false,
                null,
            ],
            default => [min((float) $coupon->discount_value, $eligible), false, null],
        };
    }

    private function percentageDiscount(Coupon $coupon, float $eligible): float
    {
        $discount = round($eligible * min(max((float) $coupon->discount_value, 0), 100) / 100, 2);

        if ($coupon->max_discount !== null) {
            $discount = min($discount, (float) $coupon->max_discount);
        }

        return $discount;
    }

    /**
     * The part of the bag the coupon is allowed to touch.
     */
    private function eligibleSubtotal(Coupon $coupon): float
    {
        $lines = $this->cart->lines();

        if ($coupon->scope === Coupon::SCOPE_ALL) {
            return round((float) $lines->sum('total'), 2);
        }

        $ids = $coupon->scope === Coupon::SCOPE_PRODUCTS
            ? $coupon->products()->pluck('products.id')->all()
            : $coupon->categories()->pluck('categories.id')->all();

        $eligible = $lines
            ->filter(fn (array $line): bool => in_array(
                $coupon->scope === Coupon::SCOPE_PRODUCTS
                    ? (int) $line['product']->getKey()
                    : (int) $line['product']->category_id,
                $ids,
                true,
            ))
            ->sum('total');

        return round((float) $eligible, 2);
    }

    /**
     * How many orders this phone has already placed with the coupon.
     */
    private function usesBy(Coupon $coupon, string $phone): int
    {
        $normalized = Customer::normalizePhone($phone);

        return Order::query()
            ->where('coupon_id', $coupon->getKey())
            ->pluck('phone')
            ->filter(fn (?string $stored): bool => Customer::normalizePhone($stored) === $normalized)
            ->count();
    }
}
