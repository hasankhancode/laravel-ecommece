<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderTrackingRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin') ?? $this->user();

        return $admin instanceof Admin && $admin->hasPermission('orders.update');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tracking_id')) {
            $this->merge(['tracking_id' => trim((string) $this->input('tracking_id'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tracking_id' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tracking_id.required' => __('Type the tracking id the courier gave you.'),
        ];
    }
}
