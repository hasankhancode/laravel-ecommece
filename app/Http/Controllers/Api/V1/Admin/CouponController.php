<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Coupon\StoreCouponRequest;
use App\Http\Requests\Admin\Coupon\UpdateCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CouponController extends ApiController
{
    use SerializesAdminData;

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $coupons = Coupon::query()
            ->when($search !== '', fn ($query) => $query->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 20), 10), 100));

        return $this->page($coupons, fn (Coupon $coupon): array => $this->couponData($coupon));
    }

    public function show(Coupon $coupon): JsonResponse
    {
        return $this->ok($this->couponData($coupon->load(['products', 'categories'])));
    }

    public function store(StoreCouponRequest $request): JsonResponse
    {
        $coupon = Coupon::query()->create($this->attributes($request));
        $this->syncScope($coupon, $request);

        return $this->ok($this->couponData($coupon->refresh()->load(['products', 'categories'])), ['created' => true]);
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): JsonResponse
    {
        $coupon->update($this->attributes($request));
        $this->syncScope($coupon, $request);

        return $this->ok($this->couponData($coupon->refresh()->load(['products', 'categories'])));
    }

    public function toggle(Coupon $coupon): JsonResponse
    {
        $coupon->update([
            'status' => $coupon->status === Coupon::STATUS_ACTIVE ? Coupon::STATUS_INACTIVE : Coupon::STATUS_ACTIVE,
        ]);

        return $this->ok($this->couponData($coupon->refresh()));
    }

    public function destroy(Coupon $coupon): JsonResponse
    {
        $coupon->delete();

        return $this->message(__('Coupon deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes($request): array
    {
        $type = $request->string('discount_type')->value();

        return [
            'code' => Str::upper($request->string('code')->trim()->value()),
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->input('description'),
            'discount_type' => $type,
            'discount_value' => $type === Coupon::DISCOUNT_FREE_DELIVERY ? null : $request->input('discount_value'),
            'max_discount' => $type === Coupon::DISCOUNT_PERCENTAGE ? $request->input('max_discount') : null,
            'min_order_value' => $request->input('min_order_value'),
            'scope' => $request->string('scope')->value(),
            'usage_limit' => $request->input('usage_limit'),
            'per_user_limit' => $request->input('per_user_limit'),
            'starts_at' => $request->input('starts_at') ?: null,
            'ends_at' => $request->input('ends_at') ?: null,
            'status' => $request->string('status')->value(),
        ];
    }

    private function syncScope(Coupon $coupon, $request): void
    {
        $coupon->products()->sync(
            $coupon->scope === Coupon::SCOPE_PRODUCTS ? (array) $request->input('product_ids', []) : [],
        );

        $coupon->categories()->sync(
            $coupon->scope === Coupon::SCOPE_CATEGORIES ? (array) $request->input('category_ids', []) : [],
        );
    }
}
