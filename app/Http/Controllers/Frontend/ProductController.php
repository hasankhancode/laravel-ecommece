<?php

namespace App\Http\Controllers\Frontend;

use App\Frontend\Cart;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Setting;
use App\Seo\SeoManager;
use App\Tracking\TrackingManager;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ProductController extends Controller
{
    /**
     * One product: its photos, the way to buy it, and the rest of its department.
     */
    public function __invoke(Product $product, TrackingManager $tracking): View
    {
        abort_unless($product->published, 404);

        $product->load(['images', 'variants', 'category.parent.parent']);

        $event = $tracking->viewContent($product, auth('customer')->user());
        $tracking->queue($event);
        view()->share('trackingEvents', [$event->toBrowser()]);

        app(SeoManager::class)->share(app(SeoManager::class)->product($product));

        return view('frontend.product', [
            'product' => $product,
            'settings' => Setting::current(),
            'quantity' => app(Cart::class)->quantity($product),
            'related' => $this->related($product),
        ]);
    }

    /**
     * Five published neighbours, the same department first, then fresh stock to fill
     * the shelf when the department is thin.
     *
     * @return Collection<int, Product>
     */
    private function related(Product $product): Collection
    {
        $neighbours = Product::query()
            ->with('images')
            ->withCount('variants')
            ->where('published', true)
            ->whereKeyNot($product->getKey())
            ->when($product->category_id !== null, fn (Builder $query) => $query
                ->where('category_id', $product->category_id))
            ->orderByDesc('in_stock')
            ->latest('id')
            ->limit(5)
            ->get();

        if ($neighbours->count() >= 5) {
            return $neighbours;
        }

        return $neighbours
            ->concat(Product::query()
                ->with('images')
                ->withCount('variants')
                ->where('published', true)
                ->whereKeyNot($product->getKey())
                ->whereNotIn('id', $neighbours->modelKeys())
                ->orderByDesc('in_stock')
                ->latest('id')
                ->limit(5 - $neighbours->count())
                ->get())
            ->values();
    }
}
