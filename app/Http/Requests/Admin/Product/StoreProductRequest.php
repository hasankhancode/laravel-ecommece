<?php

namespace App\Http\Requests\Admin\Product;

use App\Http\Requests\Admin\Concerns\CleansEditorHtml;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    use CleansEditorHtml;

    /**
     * The description is HTML from the editor, so it is rebuilt from the console's allowlist
     * before it ever reaches validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => $this->cleanEditorHtml($this->input('description')),
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('products', 'slug')],
            'sku' => ['nullable', 'string', 'max:255', Rule::unique('products', 'sku')],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:20000'],
            'keywords' => ['nullable', 'string', 'max:255'],

            'original_price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'discount_type' => ['required', Rule::in(Product::discountTypes())],
            'discount_value' => ['required', 'numeric', 'min:0', 'max:9999999'],

            'in_stock' => ['boolean'],
            'free_delivery' => ['boolean'],
            'published' => ['boolean'],

            'images' => ['array', 'max:'.Product::MAX_IMAGES],
            'images.*' => [
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],

            // Photos the form asked to drop, and photos it asked to swap out.
            'remove_images' => ['array'],
            'remove_images.*' => ['integer'],
            'replace' => ['array'],
            'replace.*' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],

            'variants' => ['array', 'max:50'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.name' => ['nullable', 'string', 'max:255'],
            'variants.*.options' => ['nullable', 'string', 'max:255'],
            'variants.*.sku' => ['nullable', 'string', 'max:255'],
            'variants.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'variants.*.in_stock' => ['boolean'],
        ];
    }

    /**
     * Checks that need the whole payload, not one field at a time.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->checkDiscountAndVariantSkus($validator);
            },
        ];
    }

    /**
     * A percentage discount tops out at 100, and a variant SKU is unique across every
     * variant — including the rows sharing one form submission.
     */
    protected function checkDiscountAndVariantSkus(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        if ($this->input('discount_type') === Product::DISCOUNT_PERCENT
            && (float) $this->input('discount_value') > 100) {
            $validator->errors()->add('discount_value', __('A percentage discount cannot be more than 100.'));
        }

        $seen = [];

        foreach ((array) $this->input('variants', []) as $index => $row) {
            $sku = trim((string) ($row['sku'] ?? ''));

            if ($sku === '') {
                continue;
            }

            if (in_array($sku, $seen, true)) {
                $validator->errors()->add("variants.{$index}.sku", __('Two variants cannot share a SKU.'));

                continue;
            }

            $seen[] = $sku;

            $taken = ProductVariant::query()
                ->where('sku', $sku)
                ->when(! empty($row['id']), fn ($query) => $query->whereKeyNot((int) $row['id']))
                ->exists();

            if ($taken) {
                $validator->errors()->add("variants.{$index}.sku", __('That SKU belongs to another variant.'));
            }
        }
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => __('A product can carry :max photos.', ['max' => Product::MAX_IMAGES]),
            'images.*.dimensions' => __('One photo is larger than :width by :height pixels. Resize it first.', [
                'width' => 6000,
                'height' => 6000,
            ]),
            'replace.*.dimensions' => __('A replacement photo is larger than :width by :height pixels. Resize it first.', [
                'width' => 6000,
                'height' => 6000,
            ]),
        ];
    }
}
