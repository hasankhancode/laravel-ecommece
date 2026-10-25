<?php

namespace App\Http\Requests\Admin\Coupon;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCouponRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The code is stored upper-cased, so it is upper-cased before it is validated and the
     * uniqueness check sees the shape the row will actually keep.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => Str::upper(trim((string) $this->input('code')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'discount_type' => ['required', Rule::in(Coupon::discountTypes())],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'required_unless:discount_type,'.Coupon::DISCOUNT_FREE_DELIVERY],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_order_value' => ['nullable', 'numeric', 'min:0'],
            'scope' => ['required', Rule::in(Coupon::scopes())],
            'product_ids' => ['nullable', 'array', 'required_if:scope,'.Coupon::SCOPE_PRODUCTS],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')],
            'category_ids' => ['nullable', 'array', 'required_if:scope,'.Coupon::SCOPE_CATEGORIES],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', Rule::in(Coupon::statuses())],
        ];
    }

    /**
     * Reject a discount that does not make sense for its own type. The field rules cannot
     * say "between 1 and 100 only when the type is percentage", so it is said here.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $type = $this->input('discount_type');
                $value = (float) $this->input('discount_value', 0);

                if ($type === Coupon::DISCOUNT_PERCENTAGE && ($value <= 0 || $value > 100)) {
                    $validator->errors()->add('discount_value', __('A percentage must be more than 0 and at most 100.'));
                }

                if ($type === Coupon::DISCOUNT_FLAT && $value <= 0) {
                    $validator->errors()->add('discount_value', __('A flat discount must be more than 0.'));
                }
            },
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_ids.required_if' => __('Pick at least one product this coupon applies to.'),
            'category_ids.required_if' => __('Pick at least one category this coupon applies to.'),
        ];
    }
}
