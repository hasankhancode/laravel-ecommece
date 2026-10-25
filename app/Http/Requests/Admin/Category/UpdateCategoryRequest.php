<?php

namespace App\Http\Requests\Admin\Category;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                Rule::unique('categories', 'slug')->ignore($this->category()),
            ],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'status' => ['required', Rule::in(Category::statuses())],
            'icon' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096',
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * Reject a placement that would build a loop or push the tree past its limit.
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

                $category = $this->category();
                $parentId = $this->integer('parent_id') ?: null;

                if ($parentId === null) {
                    return;
                }

                if ($parentId === $category->getKey() || in_array($parentId, $category->descendantIds(), true)) {
                    $validator->errors()->add('parent_id', __('A category cannot sit inside itself or inside one of its own sub categories.'));

                    return;
                }

                if (! Category::fitsInTree($parentId, $category->subtreeHeight())) {
                    $validator->errors()->add('parent_id', __('A category tree is :max levels deep, so that parent is too low down.', [
                        'max' => Category::MAX_DEPTH,
                    ]));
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
            'icon.dimensions' => __('That image is larger than :width by :height pixels. Resize it before uploading.', [
                'width' => 6000,
                'height' => 6000,
            ]),
        ];
    }

    /**
     * The category being edited.
     */
    private function category(): Category
    {
        $category = $this->route('category');

        abort_unless($category instanceof Category, 500);

        return $category;
    }
}
