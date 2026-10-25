<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreProductRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * WebP quality for a stored photo.
     */
    private const int IMAGE_QUALITY = 80;

    /**
     * List every product.
     */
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

    /**
     * Show the form for a new product.
     */
    public function create(): View
    {
        return view('admin.products.create', [
            'categories' => Category::tree(),
        ]);
    }

    /**
     * Store a new product, with its photos and variants.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($this->attributes($request));

        $this->storeImages($product, $request->file('images', []));
        $this->syncVariants($product, (array) $request->input('variants', []));

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name created.', ['name' => $product->name]));
    }

    /**
     * Show the form for an existing product.
     */
    public function edit(Product $product): View
    {
        return view('admin.products.edit', [
            'product' => $product->load(['images', 'variants']),
            'categories' => Category::tree(),
        ]);
    }

    /**
     * Update a product, its photos and its variants.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->attributes($request, $product));

        // Photos: everything the form asked for lands with this one save.
        $this->removeImages($product, (array) $request->input('remove_images', []));
        $this->replaceImages($product, (array) $request->file('replace', []));
        $this->storeImages($product, $request->file('images', []));

        $this->syncVariants($product, (array) $request->input('variants', []));

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name updated.', ['name' => $product->name]));
    }

    /**
     * Delete a product with its photos and variants.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;

        foreach ($product->images as $image) {
            $this->deleteImageFiles($image);
        }

        $product->delete();

        return redirect()
            ->route('admin.products.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * Delete the photos the form marked for removal, along with their files.
     *
     * @param  array<int, mixed>  $ids
     */
    private function removeImages(Product $product, array $ids): void
    {
        $ids = array_filter(array_map('intval', $ids));

        if ($ids === []) {
            return;
        }

        $product->images()->whereKey($ids)->get()->each(function (ProductImage $image): void {
            $this->deleteImageFiles($image);

            $image->delete();
        });
    }

    /**
     * Swap every stored photo the form handed a new file for, keeping its position.
     *
     * @param  array<int|string, mixed>  $files
     */
    private function replaceImages(Product $product, array $files): void
    {
        foreach ($files as $id => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $image = $product->images()->whereKey((int) $id)->first();

            if ($image === null) {
                continue;
            }

            $previous = $image->path;

            $image->update(['path' => $this->storePhoto($file, "replace.{$id}")['path']]);

            Storage::disk('public')->delete([$previous, ProductImage::thumbPathFor($previous)]);
        }
    }

    /**
     * The product columns a form is allowed to set. `price` is not one of them: it is
     * always derived from the original price and the discount.
     *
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

    /**
     * Use the sku the user typed, or build a free one from the name. A row that already
     * holds a generated sku keeps its number, because the row is skipped when the next
     * free number is worked out.
     */
    private function resolveSku(FormRequest $request, ?Product $product = null): string
    {
        $typed = $request->string('sku')->trim()->value();

        return $typed !== ''
            ? $typed
            : Product::generatedSku($request->string('name')->value(), $product?->getKey());
    }

    /**
     * Use the slug the user typed, or build a free one from the name.
     */
    private function resolveSlug(FormRequest $request, ?Product $product = null): string
    {
        $typed = $request->string('slug')->trim()->value();

        return $typed !== ''
            ? $typed
            : Product::uniqueSlug($request->string('name')->value(), $product?->getKey());
    }

    /**
     * Store every uploaded photo as a square WebP original, plus a smaller copy for
     * listings. Both files are written together, so neither can go missing alone.
     *
     * @param  array<int, UploadedFile>  $files
     */
    private function storeImages(Product $product, array $files): void
    {
        $files = array_values(array_filter(
            $files,
            fn ($file): bool => $file instanceof UploadedFile && $file->isValid(),
        ));

        if ($files === []) {
            return;
        }

        $position = (int) $product->images()->max('position');

        foreach ($files as $file) {
            $position++;

            $product->images()->create([
                'path' => $this->storePhoto($file)['path'],
                'position' => $position,
            ]);
        }
    }

    /**
     * Crop an upload to the two squares the interface renders, and store both. They are
     * always written together, so neither can go missing on its own.
     *
     * @return array{path: string, thumb: string}
     */
    private function storePhoto(UploadedFile $file, string $errorKey = 'images'): array
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $name = ($base !== '' ? Str::limit($base, 50, '') : 'product-photo').'-'.Str::lower(Str::random(6));

        try {
            $upload = Image::fromUpload($file)->orient();

            $path = $upload->cover(Product::IMAGE_SIZE, Product::IMAGE_SIZE)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(ProductImage::DIRECTORY, "{$name}.webp", 'public');

            $thumb = $upload->cover(Product::THUMBNAIL_SIZE, Product::THUMBNAIL_SIZE)
                ->toWebp()
                ->quality(self::IMAGE_QUALITY)
                ->storePubliclyAs(ProductImage::DIRECTORY, "{$name}-thumb.webp", 'public');
        } catch (ImageException) {
            throw ValidationException::withMessages([
                $errorKey => __('That file could not be read as an image. Upload a JPG, PNG or WebP file.'),
            ]);
        }

        if ($path === false || $thumb === false) {
            throw ValidationException::withMessages([
                $errorKey => __('The photo could not be saved. Check that the storage folder is writable.'),
            ]);
        }

        return ['path' => $path, 'thumb' => $thumb];
    }

    /**
     * Apply the variant rows the form sent: update the ones carrying an id, create the
     * rest, and delete the ones the form no longer holds.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $kept = [];

        foreach ($rows as $row) {
            $attributes = [
                'name' => $this->trimmed($row['name'] ?? null),
                'option_values' => ProductVariant::parseOptions($row['options'] ?? null),
                'sku' => $this->trimmed($row['sku'] ?? null),
                'price' => $this->trimmed($row['price'] ?? null),
                'in_stock' => (bool) ($row['in_stock'] ?? false),
            ];

            $id = $this->trimmed($row['id'] ?? null);

            /*
             | A row the user added and never filled in is not a variant. Skipping it
             | also drops an existing row whose every field has been emptied, which is
             | what emptying one means.
             */
            if ($attributes['name'] === null
                && $attributes['option_values'] === null
                && $attributes['sku'] === null
                && $attributes['price'] === null) {
                continue;
            }

            /*
             | A variant with no sku of its own is numbered under the product's: the
             | product's sku, then the variant's own letters. It happens after the check
             | above, so a row that is not a variant is still recognised as one.
             */
            if ($attributes['sku'] === null) {
                $attributes['sku'] = ProductVariant::uniqueSku(
                    $product->sku.'-'.ProductVariant::skuPrefix($this->variantLabel($attributes)),
                    $id === null ? null : (int) $id,
                );
            }

            if ($id === null) {
                $variant = $product->variants()->create($attributes);
            } else {
                $variant = $product->variants()->whereKey((int) $id)->first();

                if ($variant === null) {
                    continue;
                }

                $variant->update($attributes);
            }
            $kept[] = $variant->getKey();
        }

        $product->variants()->whereNotIn('id', $kept)->delete();
    }

    /**
     * What to call a variant that carries no name of its own: its option values joined
     * the way the form writes them.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function variantLabel(array $attributes): string
    {
        return $attributes['name']
            ?? implode(' / ', array_values((array) $attributes['option_values']));
    }

    /**
     * Remove a photo and the smaller copy beside it.
     */
    private function deleteImageFiles(ProductImage $image): void
    {
        Storage::disk('public')->delete([
            $image->path,
            ProductImage::thumbPathFor($image->path),
        ]);
    }

    private function trimmed(mixed $value): ?string
    {
        if (! is_string($value)) {
            return $value === null ? null : (string) $value;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
