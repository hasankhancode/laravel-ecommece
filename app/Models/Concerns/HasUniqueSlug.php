<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait HasUniqueSlug
{
    /**
     * Build a slug from the given text that no other row of this model is using yet.
     * Pass the row being updated as `$ignoreId` so it does not collide with itself.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: static::slugFallback();
        $slug = $base;

        for ($suffix = 2; $suffix <= 50; $suffix++) {
            $taken = static::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
                ->exists();

            if (! $taken) {
                return $slug;
            }

            $slug = $base.'-'.$suffix;
        }

        return $base.'-'.Str::lower(Str::random(6));
    }

    /**
     * What to call the slug when the source has no characters left after slugging,
     * which is what happens with a name written in a script the slugger cannot read.
     */
    protected static function slugFallback(): string
    {
        return 'item';
    }
}
