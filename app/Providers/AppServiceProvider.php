<?php

namespace App\Providers;

use App\Frontend\StoreCache;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\TrackingIntegration;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every canonical and internal link is built from the configured address, not
        // from the directory the entry script happened to be reached through.
        $root = rtrim((string) config('app.url'), '/');

        if ($root !== '') {
            URL::forceRootUrl($root);

            if (str_starts_with($root, 'https://')) {
                URL::forceScheme('https');
            }
        }

        // Catalog, content and settings changes make every storefront cache key stale.
        foreach ([
            Product::class,
            ProductImage::class,
            ProductVariant::class,
            Category::class,
            Slider::class,
            Page::class,
            Setting::class,
            TrackingIntegration::class,
            Order::class,
            OrderItem::class,
        ] as $model) {
            $model::saved(fn (): mixed => StoreCache::flush());
            $model::deleted(fn (): mixed => StoreCache::flush());
        }

        /*
         | Admin permissions are checked by ability name. Returning true grants the
         | ability; returning null leaves the decision to every other gate, so an
         | undefined ability still denies by default.
         */
        Gate::before(function (Authenticatable $user, string $ability): ?bool {
            if (! $user instanceof Admin) {
                return null;
            }

            return $user->hasPermission($ability) ? true : null;
        });
    }
}
