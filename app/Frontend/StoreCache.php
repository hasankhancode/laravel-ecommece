<?php

namespace App\Frontend;

use App\Models\Category;
use Closure;
use DateInterval;
use DateTimeInterface;
use Illuminate\Support\Facades\Cache;

/**
 * The storefront's finite cache map. Catalog and settings changes clear these keys
 * directly, so a file cache does not accumulate abandoned versions.
 */
final class StoreCache
{
    private const array BASE_KEYS = [
        'settings.current',
        'nav.categories',
        'home.page.1',
        'tracking.client',
        'listing.all.1',
    ];

    public static function remember(string $key, DateInterval|DateTimeInterface|int $ttl, Closure $callback): mixed
    {
        return Cache::remember($key, $ttl, $callback);
    }

    public static function flush(): void
    {
        $keys = self::BASE_KEYS;

        Category::query()
            ->pluck('id')
            ->each(function (int $id) use (&$keys): void {
                $keys[] = 'listing.'.$id.'.1';
            });

        foreach (array_unique($keys) as $key) {
            Cache::forget($key);
        }
    }
}
