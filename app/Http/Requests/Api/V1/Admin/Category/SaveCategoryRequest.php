<?php

namespace App\Http\Requests\Api\V1\Admin\Category;

use App\Models\Admin;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user();
        $permission = $this->route('category') === null ? 'categories.create' : 'categories.update';

        return $admin instanceof Admin && $admin->hasPermission($permission);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');

        return [
            'name' => [$category === null ? 'required' : 'sometimes', 'string', 'max:255'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category?->getKey())],
            'status' => ['sometimes', Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE])],
            'icon' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
