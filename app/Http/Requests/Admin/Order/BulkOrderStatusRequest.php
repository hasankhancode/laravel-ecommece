<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Admin;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkOrderStatusRequest extends FormRequest
{
    public const int BULK_LIMIT = 500;

    public function authorize(): bool
    {
        $admin = $this->user('admin') ?? $this->user();

        return $admin instanceof Admin && $admin->hasPermission('orders.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Order::statuses())],
            'ids' => ['required', 'array', 'min:1', 'max:'.self::BULK_LIMIT],
            'ids.*' => ['integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => __('Tick at least one order first.'),
            'ids.max' => __('That is more orders than one page holds.'),
        ];
    }
}
