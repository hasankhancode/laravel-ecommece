<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Http\Requests\Api\V1\Admin\Product\SaveProductRequest;
use App\Http\Requests\Api\V1\Admin\Product\StoreProductVariantRequest;
use App\Http\Requests\Api\V1\Admin\Product\UpdateProductVariantRequest;
use App\Http\Requests\Api\V1\Admin\Product\UploadProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ProductService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends ApiController
{
    use SerializesAdminData;

    public function __construct(private readonly ProductService $productService) {}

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

    public function store(SaveProductRequest $request): JsonResponse
    {
        $data = $request->sanitized();

        $product = $this->productService->create(
            [
                ...$data,
                'slug' => filled($data['slug'] ?? null) ? $data['slug'] : Product::uniqueSlug($data['name']),
                'sku' => filled($data['sku'] ?? null) ? $data['sku'] : Product::generatedSku($data['name']),
                'in_stock' => $request->boolean('in_stock', true),
                'free_delivery' => $request->boolean('free_delivery'),
                'published' => $request->boolean('published', true),
            ],
            $request->hasFile('image') ? [$request->file('image')] : [],
        );

        return $this->ok($this->productData($product->load(['images', 'variants', 'category'])), ['created' => true]);
    }

    public function update(SaveProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->sanitized();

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
        $this->productService->delete($product);

        return $this->message(__('Product deleted.'));
    }

    public function uploadImage(UploadProductImageRequest $request, Product $product): JsonResponse
    {
        $this->productService->storeImages($product, [$request->file('image')]);

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function deleteImage(Product $product, ProductImage $image): JsonResponse
    {
        abort_unless((int) $image->product_id === (int) $product->getKey(), 404);

        $this->productService->deleteImage($image);

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function updateVariant(UpdateProductVariantRequest $request, Product $product, ProductVariant $variant): JsonResponse
    {
        abort_unless((int) $variant->product_id === (int) $product->getKey(), 404);

        $variant->update($request->validated());

        return $this->ok($this->productData($product->refresh()->load(['images', 'variants', 'category'])));
    }

    public function storeVariant(StoreProductVariantRequest $request, Product $product): JsonResponse
    {
        $product->variants()->create([
            ...$request->validated(),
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
}
