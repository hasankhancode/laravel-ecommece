<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class BulkDeleteOrderRequest extends FormRequest
{
    public const int BULK_LIMIT = 500;

    public function authorize(): bool
    {
        $admin = $this->user('admin') ?? $this->user();

        return $admin instanceof Admin && $admin->hasPermission('orders.delete');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
