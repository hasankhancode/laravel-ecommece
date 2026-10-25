<?php

namespace App\Frontend;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

/**
 * The customer's bag, kept in the session.
 *
 * A line is a product, or a product plus one of its variants; the key is
 * `productId` or `productId:variantId`. Names, photos and prices are read from the
 * catalog every time the bag is opened or priced, so a price the console changed is
 * never shown stale and a crafted request cannot put money in the bag.
 */
final class Cart
{
    /**
     * How many of one line a bag may hold.
     */
    public const int MAX_QUANTITY = 99;

    private const string SESSION_KEY = 'frontend.cart';

    /**
     * The raw bag: line key => quantity.
     *
     * @return array<string, int>
     */
    public function contents(): array
    {
        $stored = Session::get(self::SESSION_KEY, []);

        if (! is_array($stored)) {
            return [];
        }

        $clean = [];

        foreach ($stored as $key => $quantity) {
            $key = (string) $key;
            $quantity = (int) $quantity;

            if (! preg_match('/^\d+(?::\d+)?$/', $key)) {
                continue;
            }

            if ($this->productIdOf($key) > 0 && $quantity > 0) {
                $clean[$key] = min($quantity, self::MAX_QUANTITY);
            }
        }

        return $clean;
    }

    public function add(Product $product, int $quantity = 1, ?ProductVariant $variant = null): void
    {
        $contents = $this->contents();
        $key = $this->lineKey($product, $variant);
        $current = $contents[$key] ?? 0;

        $contents[$key] = min($current + max($quantity, 1), self::MAX_QUANTITY);

        $this->store($contents);
    }

    /**
     * Set one line to an exact quantity. Zero removes the line.
     */
    public function update(Product $product, int $quantity, ?ProductVariant $variant = null): void
    {
        $contents = $this->contents();
        $key = $this->lineKey($product, $variant);

        if (! array_key_exists($key, $contents)) {
            return;
        }

        if ($quantity < 1) {
            unset($contents[$key]);
        } else {
            $contents[$key] = min($quantity, self::MAX_QUANTITY);
        }

        $this->store($contents);
    }

    public function remove(Product $product, ?ProductVariant $variant = null): void
    {
        $contents = $this->contents();
        unset($contents[$this->lineKey($product, $variant)]);
        $this->store($contents);
    }

    public function has(Product $product, ?ProductVariant $variant = null): bool
    {
        return array_key_exists($this->lineKey($product, $variant), $this->contents());
    }

    /**
     * How many of a product the bag holds: one variant's count, or every variant when
     * no variant is named.
     */
    public function quantity(Product $product, ?ProductVariant $variant = null): int
    {
        $contents = $this->contents();

        if ($variant !== null) {
            return $contents[$this->lineKey($product, $variant)] ?? 0;
        }

        return collect($contents)
            ->filter(fn (int $quantity, string $key): bool => $this->productIdOf($key) === (int) $product->getKey())
            ->sum();
    }

    /**
     * The bag as the interface draws it: each line with the catalog row and variant it
     * names. A product or variant that is gone is dropped on the way out.
     *
     * @return Collection<int, array{key: string, product: Product, variant: ProductVariant|null, variant_name: string|null, unit_price: float, quantity: int, total: float}>
     */
    public function lines(): Collection
    {
        $contents = $this->contents();

        if ($contents === []) {
            return collect();
        }

        $productIds = collect($contents)->keys()->map(fn (string $key): int => $this->productIdOf($key))->unique();
        $variantIds = collect($contents)->keys()
            ->map(fn (string $key): ?int => $this->variantIdOf($key))
            ->filter()
            ->unique();

        $products = Product::query()
            ->with('images')
            ->whereIn('id', $productIds)
            ->where('published', true)
            ->get()
            ->keyBy(fn (Product $product): int => (int) $product->getKey());

        $variants = $variantIds->isEmpty()
            ? collect()
            : ProductVariant::query()->whereIn('id', $variantIds)->get()->keyBy('id');

        $lines = collect();
        $clean = [];

        foreach ($contents as $key => $quantity) {
            $product = $products->get($this->productIdOf($key));

            if ($product === null) {
                continue;
            }

            $variantId = $this->variantIdOf($key);
            $variant = $variantId === null ? null : $variants->get($variantId);

            if ($variantId !== null && ($variant === null || (int) $variant->product_id !== (int) $product->getKey())) {
                continue;
            }

            if ($variant !== null) {
                $variant->setRelation('product', $product);
            }

            $unitPrice = round((float) ($variant?->sellingPrice() ?? $product->price), 2);

            $lines->push([
                'key' => $key,
                'product' => $product,
                'variant' => $variant,
                'variant_name' => $variant?->label(),
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'total' => round($unitPrice * $quantity, 2),
            ]);

            $clean[$key] = $quantity;
        }

        if (count($clean) !== count($contents)) {
            $this->store($clean);
        }

        return $lines->values();
    }

    public function count(): int
    {
        return array_sum($this->contents());
    }

    public function subtotal(): float
    {
        return round((float) $this->lines()->sum('total'), 2);
    }

    /**
     * The catalog a bag line might pair with: in stock, published, and not what the bag
     * already holds. Fresh rows first, because the customer's own taste led here.
     *
     * @return Collection<int, Product>
     */
    public function suggestions(): Collection
    {
        $productIds = collect($this->contents())->keys()
            ->map(fn (string $key): int => $this->productIdOf($key))
            ->unique()
            ->all();

        return Product::query()
            ->with('images')
            ->where('published', true)
            ->where('in_stock', true)
            ->when($productIds !== [], fn ($query) => $query->whereNotIn('id', $productIds))
            ->latest('id')
            ->limit(4)
            ->get();
    }

    public function isEmpty(): bool
    {
        return $this->contents() === [];
    }

    public function clear(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    private function lineKey(Product $product, ?ProductVariant $variant = null): string
    {
        return $variant === null
            ? (string) $product->getKey()
            : $product->getKey().':'.$variant->getKey();
    }

    private function productIdOf(string $key): int
    {
        return (int) explode(':', $key)[0];
    }

    private function variantIdOf(string $key): ?int
    {
        $parts = explode(':', $key);

        return isset($parts[1]) ? (int) $parts[1] : null;
    }

    /**
     * @param  array<string, int>  $contents
     */
    private function store(array $contents): void
    {
        if ($contents === []) {
            Session::forget(self::SESSION_KEY);

            return;
        }

        Session::put(self::SESSION_KEY, $contents);
    }
}
