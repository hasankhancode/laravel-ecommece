<?php

namespace App\Http\Requests\Frontend;

use App\Models\Customer;
use App\Models\DeliveryArea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The phone is stored the one way a customer is found again, and the coupon code is
     * compared in upper case so typing style never decides whether it works.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => Customer::normalizePhone($this->input('phone')),
            'coupon_code' => mb_strtoupper(trim((string) $this->input('coupon_code'))) ?: null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'delivery_area_id' => [
                'required',
                'integer',
                Rule::exists(DeliveryArea::class, 'id')->where('status', DeliveryArea::STATUS_ACTIVE),
            ],
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_area_id.required' => __('Choose the delivery area.'),
            'delivery_area_id.exists' => __('That delivery area is not available.'),
        ];
    }
}
