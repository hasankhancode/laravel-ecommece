<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Api\V1\Admin\Category\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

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

    public function store(SaveCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();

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

    public function update(SaveCategoryRequest $request, Category $category): JsonResponse
    {
        $data = $request->validated();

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
