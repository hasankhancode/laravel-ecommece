<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedSku;
use App\Models\Concerns\HasUniqueSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'sku',
    'short_description',
    'description',
    'original_price',
    'discount_type',
    'discount_value',
    'in_stock',
    'free_delivery',
    'published',
    'keywords',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasGeneratedSku, HasUniqueSlug;

    public const string DISCOUNT_NONE = 'none';

    public const string DISCOUNT_PERCENT = 'percent';

    public const string DISCOUNT_AMOUNT = 'amount';

    /**
     * Uploaded photos are cropped to this square and stored as WebP.
     */
    public const int IMAGE_SIZE = 1024;

    /**
     * The smaller square stored beside every photo, for listings.
     */
    public const int THUMBNAIL_SIZE = 400;

    /**
     * How many photos a product may carry.
     */
    public const int MAX_IMAGES = 8;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_price' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'price' => 'decimal:2',
            'in_stock' => 'boolean',
            'free_delivery' => 'boolean',
            'published' => 'boolean',
        ];
    }

    /**
     * Keep the stored price in step with the original price and the discount. `price`
     * is not fillable: it is always derived, never sent by a form.
     */
    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            $product->price = $product->calculatedPrice();
        });
    }

    /**
     * The price a customer pays, worked out in minor units so no float drift creeps in.
     */
    public function calculatedPrice(): string
    {
        $original = (int) round((float) $this->original_price * 100);

        $discounted = match ($this->discount_type) {
            self::DISCOUNT_PERCENT => $original - (int) round(
                $original * min(max((float) $this->discount_value, 0), 100) / 100
            ),
            self::DISCOUNT_AMOUNT => $original - (int) round((float) $this->discount_value * 100),
            default => $original,
        };

        return number_format(max($discounted, 0) / 100, 2, '.', '');
    }

    public function isDiscounted(): bool
    {
        return $this->discount_type !== self::DISCOUNT_NONE
            && (float) $this->discount_value > 0
            && (float) $this->price < (float) $this->original_price;
    }

    /**
     * How much cheaper than the original price this product is, rounded to a whole percent.
     */
    public function discountPercentage(): int
    {
        $original = (float) $this->original_price;

        return $original <= 0
            ? 0
            : (int) round((1 - (float) $this->price / $original) * 100);
    }

    /**
     * The discount kinds a product can carry.
     *
     * @return list<string>
     */
    public static function discountTypes(): array
    {
        return [self::DISCOUNT_NONE, self::DISCOUNT_PERCENT, self::DISCOUNT_AMOUNT];
    }

    /**
     * The category this product sits in, at whichever level of the tree.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * The product's photos, first one first.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    /**
     * The sizes, colours and other options this product is sold in.
     *
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('name');
    }

    /**
     * The image a listing shows: the one at the lowest position.
     */
    public function thumbnail(): ?ProductImage
    {
        return $this->relationLoaded('images')
            ? $this->images->first()
            : $this->images()->first();
    }

    /**
     * The keywords split back into a list, for meta tags and search.
     *
     * @return list<string>
     */
    public function keywordList(): array
    {
        return $this->keywords === null
            ? []
            : array_values(array_filter(array_map('trim', explode(',', $this->keywords))));
    }

    /**
     * What to call the slug when the name has nothing the slugger can read.
     */
    protected static function slugFallback(): string
    {
        return 'product';
    }
}
