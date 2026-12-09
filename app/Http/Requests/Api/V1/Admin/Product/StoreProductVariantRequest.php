<?php

namespace App\Http\Requests\Api\V1\Admin\Product;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Admin && $this->user()->hasPermission('products.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'option_values' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
