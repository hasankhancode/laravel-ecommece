<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Image\ImageException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Image;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductService
{
    private const int IMAGE_QUALITY = 80;

    /**
     * Create a product with its photos and variants inside a transaction.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, UploadedFile>  $images
     * @param  array<int, array<string, mixed>>  $variants
     */
    public function create(array $attributes, array $images = [], array $variants = []): Product
    {
        return DB::transaction(function () use ($attributes, $images, $variants): Product {
            $product = Product::query()->create($attributes);

            $this->storeImages($product, $images);
            $this->syncVariants($product, $variants);

            return $product;
        });
    }

    /**
     * Update a product, its photos, and its variants inside a transaction.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, mixed>  $removeIds
     * @param  array<int|string, mixed>  $replaceFiles
     * @param  array<int, UploadedFile>  $newImages
     * @param  array<int, array<string, mixed>>  $variants
     */
    public function update(
        Product $product,
        array $attributes,
        array $removeIds = [],
        array $replaceFiles = [],
        array $newImages = [],
        array $variants = [],
    ): Product {
        return DB::transaction(function () use ($product, $attributes, $removeIds, $replaceFiles, $newImages, $variants): Product {
            $product->update($attributes);

            $this->removeImages($product, $removeIds);
            $this->replaceImages($product, $replaceFiles);
            $this->storeImages($product, $newImages);
            $this->syncVariants($product, $variants);

            return $product;
        });
    }

    /**
     * Delete a product and its stored image files.
     */
    public function delete(Product $product): void
    {
        $product->loadMissing('images');

        foreach ($product->images as $image) {
            $this->deleteImageFiles($image);
        }

        DB::transaction(fn () => $product->delete());
    }

    /**
     * Store uploaded photos for a product.
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeImages(Product $product, array $files): void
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
     * Delete a single product image and its files.
     */
    public function deleteImage(ProductImage $image): void
    {
        $this->deleteImageFiles($image);
        $image->delete();
    }

    /**
     * Crop an upload to the two squares the interface renders and store both.
     *
     * @return array{path: string, thumb: string}
     */
    public function storePhoto(UploadedFile $file, string $errorKey = 'images'): array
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

            if ($attributes['name'] === null
                && $attributes['option_values'] === null
                && $attributes['sku'] === null
                && $attributes['price'] === null) {
                continue;
            }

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
     * @param  array<string, mixed>  $attributes
     */
    private function variantLabel(array $attributes): string
    {
        return $attributes['name']
            ?? implode(' / ', array_values((array) $attributes['option_values']));
    }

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
