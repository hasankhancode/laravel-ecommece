<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Admin\Concerns\StoresImages;
use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Admin\Concerns\CleansEditorHtml;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends ApiController
{
    use CleansEditorHtml;
    use SerializesAdminData;
    use StoresImages;

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $products = Product::query()
            ->with(['images', 'category'])
            ->withCount('variants')
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $group) use ($search): void {
                $group->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            }))
            ->when($request->filled('category_id'), fn (Builder $query) => $query->where('category_id', $request->integer('category_id')))
            ->when($request->filled('published'), fn (Builder $query) => $query->where('published', $request->boolean('published')))
            ->when($request->filled('in_stock'), fn (Builder $query) => $query->where('in_stock', $request->boolean('in_stock')))
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 20), 10), 100));

        return $this->page($products, fn (Product $product): array => $this->productData($product));
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['images', 'variants', 'category']);

        return $this->ok($this->productData($product));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $product = Product::query()->create([
            ...$data,
            'slug' => filled($data['slug'] ?? null) ? $data['slug'] : Product::uniqueSlug($data['name']),
            'sku' => filled($data['sku'] ?? null) ? $data['sku'] : Product::generatedSku($data['name']),
            'in_stock' => $request->boolean('in_stock', true),
            'free_delivery' => $request->boolean('free_delivery'),
            'published' => $request->boolean('published', true),
        ]);

        if ($request->hasFile('image')) {
            $this->storePhoto($product, $request->file('image'));
        }

        return $this->ok($this->productData($product->load(['images', 'variants', 'category'])), ['created' => true]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $this->validated($request, $product);

        if (array_key_exists('slug', $data) && blank($data['slug'])) {
            $data['slug'] = Product::uniqueSlug($data['name'] ?? $product->name, $product->getKey());
        }

        if (array_key_exists('sku', $data) && blank($data['sku'])) {
            $data['sku'] = Product::generatedSku($data['name'] ?? $product->name, $product->getKey());
        }

        $product->update($data);

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function destroy(Product $product): JsonResponse
    {
        foreach ($product->images as $image) {
            Storage::disk('public')->delete([
                $image->path,
                ProductImage::thumbPathFor($image->path),
            ]);
        }

        $product->delete();

        return $this->message(__('Product deleted.'));
    }

    public function uploadImage(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $this->storePhoto($product, $request->file('image'));

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function deleteImage(Product $product, ProductImage $image): JsonResponse
    {
        abort_unless((int) $image->product_id === (int) $product->getKey(), 404);

        Storage::disk('public')->delete([
            $image->path,
            ProductImage::thumbPathFor($image->path),
        ]);

        $image->delete();

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function updateVariant(Request $request, Product $product, ProductVariant $variant): JsonResponse
    {
        abort_unless((int) $variant->product_id === (int) $product->getKey(), 404);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'sku' => ['sometimes', 'nullable', 'string', 'max:255'],
            'price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'option_values' => ['sometimes', 'nullable', 'array'],
        ]);

        $variant->update($data);

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function storeVariant(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['sometimes', 'boolean'],
            'option_values' => ['sometimes', 'nullable', 'array'],
        ]);

        $product->variants()->create([
            ...$data,
            'in_stock' => $request->boolean('in_stock', true),
        ]);

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])), ['created' => true]);
    }

    public function destroyVariant(Product $product, ProductVariant $variant): JsonResponse
    {
        abort_unless((int) $variant->product_id === (int) $product->getKey(), 404);

        $variant->delete();

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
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
        ]);

        if (array_key_exists('description', $data)) {
            $data['description'] = $this->cleanEditorHtml($data['description']);
        }

        return $data;
    }

    private function storePhoto(Product $product, mixed $file): void
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $name = ($base !== '' ? Str::limit($base, 50, '') : 'product-photo').'-'.Str::lower(Str::random(6));

        try {
            $upload = Image::fromUpload($file)->orient();

            $path = $upload->cover(Product::IMAGE_SIZE, Product::IMAGE_SIZE)
                ->toWebp()
                ->quality(82)
                ->storePubliclyAs(ProductImage::DIRECTORY, "{$name}.webp", 'public');

            $upload->cover(Product::THUMBNAIL_SIZE, Product::THUMBNAIL_SIZE)
                ->toWebp()
                ->quality(82)
                ->storePubliclyAs(ProductImage::DIRECTORY, "{$name}-thumb.webp", 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                'image' => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false) {
            throw ValidationException::withMessages([
                'image' => __('The photo could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        $product->images()->create([
            'path' => $path,
            'position' => ((int) $product->images()->max('position')) + 1,
        ]);
    }
}
