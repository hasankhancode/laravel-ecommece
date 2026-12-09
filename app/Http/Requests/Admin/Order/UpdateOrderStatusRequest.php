<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Admin;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends FormRequest
{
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
        ];
    }
}
