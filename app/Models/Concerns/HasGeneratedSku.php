<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait HasGeneratedSku
{
    /**
     * A sku built from the given name that no other row of this model is using: the
     * name's letters and the first free number, three digits wide — `WHP-001`. Pass the
     * row being updated as `$ignoreId` so it does not collide with itself.
     */
    public static function generatedSku(string $name, ?int $ignoreId = null): string
    {
        $prefix = static::skuPrefix($name);

        for ($number = 1; $number <= 999; $number++) {
            $sku = $prefix.'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);

            if (! static::skuIsTaken($sku, $ignoreId)) {
                return $sku;
            }
        }

        return $prefix.'-'.Str::upper(Str::random(4));
    }

    /**
     * The given sku, or the same one with `-2`, `-3` and so on after it when another
     * row already holds it.
     */
    public static function uniqueSku(string $sku, ?int $ignoreId = null): string
    {
        if (! static::skuIsTaken($sku, $ignoreId)) {
            return $sku;
        }

        for ($suffix = 2; $suffix <= 99; $suffix++) {
            if (! static::skuIsTaken($candidate = $sku.'-'.$suffix, $ignoreId)) {
                return $candidate;
            }
        }

        return $sku.'-'.Str::upper(Str::random(4));
    }

    /**
     * The letters an auto generated sku starts with: the first letter of up to three
     * words, padded out of the first word when the name is only one or two words long.
     * A name with nothing the transliterator can read, such as one written in another
     * script, falls back to a fixed prefix.
     */
    public static function skuPrefix(string $name): string
    {
        // A name written only in another script has no Latin letters to build a
        // readable prefix from, and the transliterator would invent ones.
        if (preg_match('/[A-Za-z]/', $name) !== 1) {
            return static::skuFallbackPrefix();
        }

        $words = preg_split('/[^A-Z]+/', Str::upper(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if ($words === []) {
            return static::skuFallbackPrefix();
        }

        $letters = '';

        foreach (array_slice($words, 0, 3) as $word) {
            $letters .= $word[0];
        }

        /* One and two word names pad out of the words themselves, so `Headphones` is
           `HEA` and `T-Shirt` is `TSH` rather than a single letter. */
        foreach ($words as $word) {
            for ($index = 1; isset($word[$index]) && strlen($letters) < 3; $index++) {
                $letters .= $word[$index];
            }
        }

        return $letters;
    }

    /**
     * What to call a sku when the name has no letters the transliterator can read.
     */
    protected static function skuFallbackPrefix(): string
    {
        return 'PRD';
    }

    /**
     * Whether another row of this model already carries the sku.
     */
    protected static function skuIsTaken(string $sku, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where('sku', $sku)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists();
    }
}
