@props(['count' => 0])

@php
    $item = 'flex flex-col items-center justify-center gap-1 py-2 text-[10px] font-medium leading-none transition-colors';
    $idle = 'text-ink-soft hover:text-accent';
@endphp

<nav
    aria-label="{{ __('Mobile navigation') }}"
    data-product-hidden="false"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white shadow-[0_-4px_16px_rgba(16,24,40,0.08)] transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[product-hidden=true]:translate-y-full md:hidden"
    style="padding-bottom: env(safe-area-inset-bottom)"
>
    <ul class="grid grid-cols-5">
        <li>
            <a
                href="{{ route('home') }}"
                @class([$item, request()->routeIs('home') ? 'text-accent' : $idle])
            >
                <x-frontend.icon name="home" :size="21" />
                {{ __('Home') }}
            </a>
        </li>

        <li>
            <button
                type="button"
                data-nav-open
                aria-controls="nav-drawer"
                @class([$item, $idle, 'w-full'])
            >
                <x-frontend.icon name="bars-staggered" :size="21" />
                {{ __('Menu') }}
            </button>
        </li>

        <li>
            <button
                type="button"
                data-cart-open
                aria-controls="cart-drawer"
                aria-haspopup="dialog"
                @class([$item, $idle, 'relative w-full'])
            >
                <span class="relative">
                    <x-frontend.icon name="bag" :size="21" />
                    <span
                        data-cart-count
                        data-empty="{{ $count === 0 ? 'true' : 'false' }}"
                        class="absolute -top-1.5 -right-2 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold leading-none text-white data-[empty=true]:hidden [font-variant-numeric:tabular-nums]"
                    >{{ $count }}</span>
                </span>
                {{ __('Cart') }}
            </button>
        </li>

        <li>
            <button
                type="button"
                data-search-toggle
                aria-controls="mobile-search-panel"
                aria-expanded="false"
                @class([$item, $idle, 'w-full'])
            >
                <x-frontend.icon name="search" :size="21" />
                {{ __('Search') }}
            </button>
        </li>

        <li>
            <a
                href="{{ auth('customer')->check() ? route('frontend.account.dashboard') : route('frontend.account.login') }}"
                @class([$item, request()->routeIs('frontend.account.*') ? 'text-accent' : $idle])
            >
                <x-frontend.icon name="user" :size="21" />
                {{ __('Account') }}
            </a>
        </li>
    </ul>
</nav>
