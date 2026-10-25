<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Coupon\StoreCouponRequest;
use App\Http\Requests\Admin\Coupon\UpdateCouponRequest;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CouponController extends Controller
{
    /**
     * How many coupons the list shows at a time.
     */
    private const int COUPONS_PER_PAGE = 20;

    /**
     * How many products or categories the scope picker offers for one search.
     */
    private const int OPTIONS_LIMIT = 30;

    /**
     * The discount codes, with the four numbers the shop asks about first: how many there
     * are, how many work right now, how many have run out, and how often they have been used.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $coupons = Coupon::query()
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%"),
            ))
            ->orderByDesc('id')
            ->paginate(self::COUPONS_PER_PAGE)
            ->withQueryString();

        return view('admin.coupons.index', [
            'coupons' => $coupons,
            'search' => $search,
            'total' => Coupon::query()->count(),
            'active' => Coupon::query()->usable()->count(),
            'expired' => Coupon::query()->expired()->count(),
            'used' => (int) Coupon::query()->sum('used_count'),
        ]);
    }

    /**
     * Show the form for a new coupon.
     */
    public function create(): View
    {
        return view('admin.coupons.create', [
            'coupon' => null,
            'action' => route('admin.coupons.store'),
            'method' => 'POST',
            'submitLabel' => __('Create coupon'),
        ]);
    }

    /**
     * Store a new coupon, with the products or categories it is limited to.
     */
    public function store(StoreCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($this->attributes($request));

        $this->syncScope($coupon, $request);

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', __('Coupon :code created.', ['code' => $coupon->code]));
    }

    /**
     * Show the form for an existing coupon.
     */
    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', [
            'coupon' => $coupon->load(['products:id,name', 'categories:id,name,parent_id']),
            'action' => route('admin.coupons.update', $coupon),
            'method' => 'PUT',
            'submitLabel' => __('Save coupon'),
        ]);
    }

    /**
     * Update an existing coupon and the set it is limited to.
     */
    public function update(UpdateCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->attributes($request));

        $this->syncScope($coupon, $request);

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', __('Coupon :code updated.', ['code' => $coupon->code]));
    }

    /**
     * Switch a coupon on or off, from the list, without opening its form.
     */
    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->update([
            'status' => $coupon->isActive() ? Coupon::STATUS_INACTIVE : Coupon::STATUS_ACTIVE,
        ]);

        return back()->with('status', $coupon->isActive()
            ? __('Coupon :code is on.', ['code' => $coupon->code])
            : __('Coupon :code is off.', ['code' => $coupon->code]));
    }

    /**
     * Delete a coupon. Its scope rows go with it through the foreign key.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;

        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('status', __('Coupon :code deleted.', ['code' => $code]));
    }

    /**
     * The scope picker's own endpoint: the products or categories a search finds, as plain
     * rows the dialog lists. Products are searched; categories come back whole when the
     * search is empty, because there are few.
     */
    public function options(Request $request): JsonResponse
    {
        $type = $request->query('type') === 'categories' ? 'categories' : 'products';
        $search = trim((string) $request->query('search', ''));

        if ($type === 'categories') {
            $options = Category::query()
                ->with('parent.parent')
                ->when($search !== '', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))
                ->orderBy('name')
                ->limit(self::OPTIONS_LIMIT)
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->getKey(),
                    'label' => $category->path(),
                ]);

            return response()->json(['options' => $options]);
        }

        $options = Product::query()
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%"),
            ))
            ->orderBy('name')
            ->limit(self::OPTIONS_LIMIT)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->getKey(),
                'label' => $product->name,
                'meta' => $product->sku,
            ]);

        return response()->json(['options' => $options]);
    }

    /**
     * The coupon's own columns, with the fields that do not belong to its discount type
     * cleared, so a flat coupon can never carry a percentage cap.
     *
     * @return array<string, mixed>
     */
    private function attributes(FormRequest $request): array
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

    /**
     * Write the set the coupon is limited to, and clear the pivot it is not using, so
     * switching scope never leaves a stale list behind.
     */
    private function syncScope(Coupon $coupon, FormRequest $request): void
    {
        $coupon->products()->sync(
            $coupon->scope === Coupon::SCOPE_PRODUCTS ? (array) $request->input('product_ids', []) : [],
        );

        $coupon->categories()->sync(
            $coupon->scope === Coupon::SCOPE_CATEGORIES ? (array) $request->input('category_ids', []) : [],
        );
    }
}
