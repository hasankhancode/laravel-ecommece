<?php

namespace App\Models;

use App\Models\Concerns\HasGeneratedSku;
use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'name', 'option_values', 'sku', 'price', 'in_stock'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasGeneratedSku;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'option_values' => 'array',
            'price' => 'decimal:2',
            'in_stock' => 'boolean',
        ];
    }

    /**
     * The product this variant belongs to.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The label to show: the stored name, or the option values joined when it is blank.
     */
    public function label(): string
    {
        if (filled($this->name)) {
            return $this->name;
        }

        return implode(' / ', array_values((array) $this->option_values));
    }

    /**
     * What this variant sells for. A blank price means the product's own price.
     */
    public function sellingPrice(): string
    {
        return $this->price ?? $this->product->price;
    }

    /**
     * The option values written the way the form takes them back: "Size: M, Colour: Red".
     */
    public function optionsText(): string
    {
        return collect((array) $this->option_values)
            ->map(fn ($value, $key): string => "{$key}: {$value}")
            ->implode(', ');
    }

    /**
     * Read "Size: M, Colour: Red" back into an array. Anything without a colon is
     * ignored rather than rejected, so a half typed row never blocks a save.
     *
     * @return array<string, string>|null
     */
    public static function parseOptions(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $options = [];

        foreach (explode(',', $raw) as $pair) {
            if (! str_contains($pair, ':')) {
                continue;
            }

            [$key, $value] = explode(':', $pair, 2);

            $key = trim($key);
            $value = trim($value);

            if ($key !== '' && $value !== '') {
                $options[$key] = $value;
            }
        }

        return $options === [] ? null : $options;
    }
}
