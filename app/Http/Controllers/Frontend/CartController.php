<?php

namespace App\Http\Controllers\Frontend;

use App\Frontend\Cart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\StoreCartItemRequest;
use App\Http\Requests\Frontend\UpdateCartItemRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Tracking\TrackingManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly Cart $cart) {}

    /**
     * Add one product, or raise the count of a line the bag already holds.
     */
    public function store(StoreCartItemRequest $request): RedirectResponse|JsonResponse
    {
        $product = Product::query()
            ->with('variants')
            ->where('published', true)
            ->findOrFail($request->integer('product_id'));

        if (! $product->in_stock) {
            return $this->refuse($request, __('That item is sold out. Nothing was added.'));
        }

        $variantId = $request->integer('variant_id');

        if ($product->variants->isNotEmpty() && $variantId === 0) {
            return $this->refuse($request, __('Choose an option before adding this item.'));
        }

        $variant = $variantId > 0 ? $this->variantFor($product, $variantId) : null;

        if ($variantId > 0 && $variant === null) {
            return $this->refuse($request, __('That option is no longer available.'));
        }

        if ($variant !== null && ! $variant->in_stock) {
            return $this->refuse($request, __('That option is sold out. Nothing was added.'));
        }

        $this->cart->add($product, $request->integer('quantity') ?: 1, $variant);

        $tracking = app(TrackingManager::class);
        $event = $tracking->addToCart(
            $product,
            $request->integer('quantity') ?: 1,
            $variant,
            auth('customer')->user(),
        );
        $tracking->queue($event);

        $message = $variant === null
            ? __(':name is in your bag.', ['name' => $product->name])
            : __(':name (:option) is in your bag.', ['name' => $product->name, 'option' => $variant->label()]);

        if (! $request->wantsJson() && $request->input('redirect') === 'checkout') {
            return redirect()->route('frontend.checkout')->with('status', $message);
        }

        return $this->answer($request, $message, tracking: $event->toBrowser());
    }

    /**
     * Set one line's quantity. Zero removes it, which is what the minus control sends
     * when the line is at one.
     */
    public function update(UpdateCartItemRequest $request, Product $product): RedirectResponse|JsonResponse
    {
        $variantId = $request->integer('variant_id');
        $variant = $variantId > 0 ? $this->variantFor($product, $variantId) : null;

        if ($variantId > 0 && $variant === null) {
            return $this->refuse($request, __('That option is no longer available.'));
        }

        $this->cart->update($product, $request->integer('quantity'), $variant);

        return $this->answer($request, __('Your bag was updated.'), wantPanel: false);
    }

    public function destroy(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $variantId = $request->integer('variant_id');
        $variant = $variantId > 0 ? $this->variantFor($product, $variantId) : null;

        if ($variantId > 0 && $variant === null) {
            return $this->refuse($request, __('That option is no longer available.'));
        }

        $this->cart->remove($product, $variant);

        return $this->answer($request, __(':name was removed from your bag.', ['name' => $product->name]), wantPanel: false);
    }

    /**
     * The drawer's own body, asked for after every change so the customer never sees a
     * stale bag next to a fresh count.
     */
    public function panel(): JsonResponse
    {
        return response()->json([
            'html' => $this->drawerBody()->render(),
            'count' => $this->cart->count(),
            'subtotal' => $this->cart->subtotal(),
        ]);
    }

    private function answer(Request $request, string $status, bool $wantPanel = true, ?array $tracking = null): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'status' => $status,
                'count' => $this->cart->count(),
                'html' => $wantPanel ? $this->drawerBody()->render() : null,
                'tracking' => $tracking,
            ]);
        }

        return back()->with('status', $status);
    }

    private function refuse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return back()->with('error', $message);
    }

    private function drawerBody(): View
    {
        return view('components.frontend.cart-body', [
            'lines' => $this->cart->lines(),
            'subtotal' => $this->cart->subtotal(),
            'count' => $this->cart->count(),
            'suggestions' => $this->cart->suggestions(),
        ]);
    }

    /**
     * The variant only counts when it belongs to this product.
     */
    private function variantFor(Product $product, int $variantId): ?ProductVariant
    {
        return ProductVariant::query()
            ->whereKey($variantId)
            ->where('product_id', $product->getKey())
            ->first();
    }
}
