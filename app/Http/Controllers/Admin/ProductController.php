<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreProductRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $productService) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $products = Product::query()
            ->with(['images', 'category'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%"),
            ))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::tree(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->productService->create(
            $this->attributes($request),
            (array) $request->file('images', []),
            (array) $request->input('variants', []),
        );

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name created.', ['name' => $product->name]));
    }

    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product->load(['images', 'variants']),
            'categories' => Category::tree(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->update(
            $product,
            $this->attributes($request, $product),
            (array) $request->input('remove_images', []),
            (array) $request->file('replace', []),
            (array) $request->file('images', []),
            (array) $request->input('variants', []),
        );

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name updated.', ['name' => $product->name]));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $this->productService->delete($product);

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(FormRequest $request, ?Product $product = null): array
    {
        return [
            ...$request->safe()->only([
                'category_id',
                'name',
                'short_description',
                'description',
                'original_price',
                'discount_type',
                'discount_value',
                'keywords',
            ]),
            'slug' => $this->resolveSlug($request, $product),
            'sku' => $this->resolveSku($request, $product),
            'in_stock' => $request->boolean('in_stock'),
            'free_delivery' => $request->boolean('free_delivery'),
            'published' => $request->boolean('published'),
        ];
    }

    private function resolveSku(FormRequest $request, ?Product $product = null): string
    {
        $typed = $request->string('sku')->trim()->value();

        return $typed !== ''
            ? $typed
            : Product::generatedSku($request->string('name')->value(), $product?->getKey());
    }

    private function resolveSlug(FormRequest $request, ?Product $product = null): string
    {
        $typed = $request->string('slug')->trim()->value();

        return $typed !== ''
            ? $typed
            : Product::uniqueSlug($request->string('name')->value(), $product?->getKey());
    }
}
