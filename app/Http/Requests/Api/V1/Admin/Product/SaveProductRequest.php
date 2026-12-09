<?php

namespace App\Http\Requests\Api\V1\Admin\Product;

use App\Http\Requests\Admin\Concerns\CleansEditorHtml;
use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    use CleansEditorHtml;

    public function authorize(): bool
    {
        $admin = $this->user();
        $permission = $this->route('product') === null ? 'products.create' : 'products.update';

        return $admin instanceof Admin && $admin->hasPermission($permission);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'name' => [$product === null ? 'required' : 'sometimes', 'string', 'max:255'],
            'category_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($product?->getKey())],
            'sku' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('products', 'sku')->ignore($product?->getKey())],
            'short_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'description' => ['sometimes', 'nullable', 'string'],
            'original_price' => [$product === null ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'discount_type' => ['sometimes', Rule::in([Product::DISCOUNT_NONE, Product::DISCOUNT_PERCENT, Product::DISCOUNT_AMOUNT])],
            'discount_value' => ['sometimes', 'numeric', 'min:0'],
            'keywords' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'in_stock' => ['sometimes', 'boolean'],
            'free_delivery' => ['sometimes', 'boolean'],
            'published' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sanitized(): array
    {
        $data = $this->validated();

        if (array_key_exists('description', $data)) {
            $data['description'] = $this->cleanEditorHtml($data['description']);
        }

        return $data;
    }
}
