<?php

namespace App\Http\Requests\Admin\Order;

use App\Models\Admin;
use App\Models\Order;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin') ?? $this->user();

        return $admin instanceof Admin && $admin->hasPermission('orders.update');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('comment')) {
            $this->merge(['comment' => trim((string) $this->input('comment'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'comment' => ['required', 'string', 'max:1000'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $order = $this->route('order');

        if (! $this->expectsJson() && $order instanceof Order) {
            session()->flash('comment_order', $order->getKey());
        }

        parent::failedValidation($validator);
    }
}
