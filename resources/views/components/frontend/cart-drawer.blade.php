@props(['lines', 'subtotal', 'count', 'suggestions'])

<div
    data-cart-scrim
    data-open="false"
    aria-hidden="true"
    class="store-scrim"
></div>

<aside
    id="cart-drawer"
    data-cart-drawer
    data-panel-url="{{ route('frontend.cart.panel') }}"
    data-open="false"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="cart-drawer-title"
    class="store-drawer bg-[#f5f6f7]!"
>
    <header class="flex items-center justify-between gap-4 border-b border-black/5 bg-white px-4 py-3">
        <h2 id="cart-drawer-title" class="text-[12.5px] font-semibold uppercase tracking-[0.12em] text-ink">
            {{ __('Shopping cart') }}
        </h2>

        <button type="button" data-cart-close class="flex items-center gap-1.5 text-[13px] text-ink-soft transition-colors hover:text-ink">
            {{ __('Close') }}
            <x-frontend.icon name="arrow" :size="15" />
        </button>
    </header>

    <div class="store-drawer-body flex-1 overflow-y-auto px-4">
        <div data-cart-panel class="flex min-h-full flex-col pb-4">
            <x-frontend.cart-body :lines="$lines" :subtotal="$subtotal" :count="$count" :suggestions="$suggestions" />
        </div>
    </div>
</aside>
