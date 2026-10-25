<?php

namespace App\Models;

use Database\Factories\ProductImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable(['product_id', 'path', 'position'])]
class ProductImage extends Model
{
    /** @use HasFactory<ProductImageFactory> */
    use HasFactory;

    /**
     * Where optimized photos are stored on the public disk.
     */
    public const string DIRECTORY = 'products';

    /**
     * The product this photo belongs to.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    /**
     * The smaller copy stored beside this original. Listings load this one, so a 48
     * pixel thumbnail never costs a full size download.
     */
    public function thumbUrl(): string
    {
        return Storage::disk('public')->url(self::thumbPathFor($this->path));
    }

    /**
     * Derive a thumbnail's path from its original's. The pair is always written and
     * deleted together, so no column is needed to remember it.
     */
    public static function thumbPathFor(string $path): string
    {
        return Str::replaceLast('.webp', '-thumb.webp', $path);
    }
}
