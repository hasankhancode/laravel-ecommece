<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CategoryController extends ApiController
{
    use SerializesAdminData;
    use StoresImages;

    public function index(): JsonResponse
    {
        $categories = Category::tree();
        $counts = Category::query()->withCount('products')->pluck('products_count', 'id');

        $categories->each(function (Category $category) use ($counts): void {
            $category->products_count = (int) ($counts[$category->getKey()] ?? 0);
        });

        return $this->ok($categories->map(fn (Category $category): array => $this->categoryData($category))->values()->all());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $category = Category::query()->create([
            ...$data,
            'slug' => filled($data['slug'] ?? null) ? $data['slug'] : Category::uniqueSlug($data['name']),
            'status' => $data['status'] ?? Category::STATUS_ACTIVE,
            'icon_path' => $request->hasFile('icon')
                ? $this->storeIcon($request, null)
                : null,
        ]);

        return $this->ok($this->categoryData($category->loadCount('products')), ['created' => true]);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $data = $this->validated($request, $category);

        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            $data['slug'] = Category::uniqueSlug($data['name'] ?? $category->name, $category->getKey());
        }

        if ($request->hasFile('icon')) {
            $data['icon_path'] = $this->storeIcon($request, $category->icon_path);
        }

        $category->update($data);

        return $this->ok($this->categoryData($category->refresh()->loadCount('products')));
    }

    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return $this->message(__(':name still has products in it. Move them to another category first.', ['name' => $category->name]), 422);
        }

        if ($category->children()->exists()) {
            return $this->message(__(':name still has sub categories under it. Delete or move them first.', ['name' => $category->name]), 422);
        }

        if ($category->icon_path !== null) {
            Storage::disk('public')->delete($category->icon_path);
        }

        $category->delete();

        return $this->message(__('Category deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => [$category === null ? 'required' : 'sometimes', 'string', 'max:255'],
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:categories,id'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:255', Rule::unique('categories', 'slug')->ignore($category?->getKey())],
            'status' => ['sometimes', Rule::in([Category::STATUS_ACTIVE, Category::STATUS_INACTIVE])],
            'icon' => ['sometimes', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
    }

    private function storeIcon(Request $request, ?string $previous): string
    {
        return $this->storeImage(
            $request->file('icon'),
            'icon',
            Category::ICON_DIRECTORY,
            fn ($image) => $image->cover(Category::ICON_SIZE, Category::ICON_SIZE),
            $previous,
        );
    }
}
