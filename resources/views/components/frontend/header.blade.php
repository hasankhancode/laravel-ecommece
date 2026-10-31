@props(['settings', 'count' => 0, 'categories'])

<header
    data-store-header
    class="sticky top-0 z-40 border-b border-accent/20 bg-surface transition-[translate,box-shadow,border-color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[hidden=true]:-translate-y-[var(--store-hide,72px)] data-[hidden=true]:shadow-none data-[scrolled=true]:shadow-[0_2px_10px_rgba(16,24,40,0.06)]"
>
    <div
        data-header-top
        class="relative mx-auto flex h-[62px] w-full max-w-[1440px] items-center gap-3 px-4 sm:px-6 md:h-[76px] md:gap-5 lg:px-10"
    >
        <button
            type="button"
            data-nav-open
            aria-controls="nav-drawer"
            aria-label="{{ __('Open menu') }}"
            class="-ml-2 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md text-ink-soft transition-colors hover:bg-accent-soft hover:text-ink md:hidden"
        >
            <x-frontend.icon name="bars-staggered" :size="23" />
        </button>

        <a
            href="{{ route('home') }}"
            aria-label="{{ $settings->shopName() }} — {{ __('home') }}"
            class="inline-flex shrink-0 items-center max-md:absolute max-md:left-1/2 max-md:-translate-x-1/2"
        >
            @if ($settings->logoUrl())
                <img
                    src="{{ $settings->logoUrl() }}"
                    alt="{{ $settings->shopName() }}"
                    width="160"
                    height="44"
                    class="h-[36px] w-auto max-w-[190px] object-contain lg:h-[40px]"
                >
            @else
                <span class="display text-[23px] leading-none lg:text-[27px]">{{ $settings->shopName() }}</span>
            @endif
        </a>

        <div class="hidden min-w-0 flex-1 justify-center md:flex">
            <x-frontend.search-form class="w-full max-w-[600px]" />
        </div>

        <div class="ml-auto flex shrink-0 items-center gap-0.5 md:ml-0 md:gap-1 lg:gap-1.5">
            <div class="hidden items-center gap-0.5 lg:flex">
                <x-frontend.nav-action icon="truck" :label="__('Track order')" :href="route('frontend.track-order')" />
            </div>

            <x-frontend.nav-action
                icon="bag"
                :label="__('Cart')"
                label-class="hidden sm:inline"
                :badge="$count"
                data-cart-open
                aria-controls="cart-drawer"
                aria-haspopup="dialog"
            />

            <span class="mx-1 hidden h-5 w-px bg-line sm:block" aria-hidden="true"></span>

            <a
                href="{{ auth('customer')->check() ? route('frontend.account.dashboard') : route('frontend.account.login') }}"
                class="inline-flex items-center gap-2 rounded-md px-2 py-1.5 text-[12.5px] font-medium text-ink-soft transition-colors hover:bg-accent-soft hover:text-ink focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <x-frontend.icon name="user" :size="19" />
                <span class="hidden xl:inline">{{ auth('customer')->check() ? __('Account') : __('Log in') }}</span>
            </a>
        </div>
    </div>

    <div
        id="mobile-search-panel"
        data-search-panel
        data-open="false"
        aria-hidden="true"
        inert
        class="group grid grid-rows-[0fr] overflow-hidden px-3 transition-[grid-template-rows] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:grid-rows-[1fr] sm:px-5 md:hidden"
    >
        <div class="min-h-0 overflow-hidden pb-0 transition-[padding] duration-300 group-data-[open=true]:pb-2">
            <div class="mx-auto w-full max-w-[1440px]">
                <x-frontend.search-form class="w-full" />
            </div>
        </div>
    </div>

    <x-frontend.category-nav :categories="$categories" />
</header>
