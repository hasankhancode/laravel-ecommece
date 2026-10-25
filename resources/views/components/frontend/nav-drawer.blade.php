@props(['settings', 'count' => 0, 'categories'])

@php
    $phone = $settings->contact_phone;
    $whatsapp = $settings->whatsapp_number;
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $whatsappDigits = $digits($whatsapp);
@endphp

<div data-nav-scrim data-open="false" aria-hidden="true" class="store-scrim"></div>

<aside
    id="nav-drawer"
    data-nav-drawer
    data-open="false"
    aria-hidden="true"
    role="dialog"
    aria-modal="true"
    aria-labelledby="nav-drawer-title"
    class="store-drawer store-drawer-left w-[300px] md:w-[320px]"
>
    <header class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
        <h2 id="nav-drawer-title" class="min-w-0">
            @if ($settings->logoUrl())
                <img
                    src="{{ $settings->logoUrl() }}"
                    alt="{{ $settings->shopName() }}"
                    width="180"
                    height="44"
                    loading="lazy"
                    decoding="async"
                    class="h-8 w-auto max-w-[150px] object-contain"
                >
            @else
                <span class="display text-[22px] leading-none">{{ $settings->shopName() }}</span>
            @endif
        </h2>
        <button
            type="button"
            data-nav-close
            aria-label="{{ __('Close menu') }}"
            class="-mr-1.5 rounded-full p-2 text-ink-soft transition-colors hover:bg-paper-deep hover:text-ink"
        >
            <x-frontend.icon name="close" :size="18" />
        </button>
    </header>

    <div class="flex-1 overflow-y-auto">
        <div class="px-5 pt-5">
            @php
                $accountCustomer = auth('customer')->user();
            @endphp

            <section aria-label="{{ __('Account') }}" class="rounded-md border border-line bg-paper p-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md bg-accent-soft text-accent">
                        <x-frontend.icon name="user" :size="20" />
                    </span>

                    <div class="min-w-0 flex-1">
                        @if ($accountCustomer !== null)
                            <p class="truncate text-[14.5px] font-semibold leading-tight text-ink">
                                {{ __('Hello, :name', ['name' => $accountCustomer->name]) }}
                            </p>
                            <p class="mt-1 text-[12px] leading-relaxed text-ink-muted">{{ $accountCustomer->phone }}</p>

                            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                <a
                                    href="{{ route('frontend.account.dashboard') }}"
                                    class="text-[12px] font-semibold text-accent transition-colors hover:text-accent-hover"
                                >{{ __('My account') }}</a>
                                <a
                                    href="{{ route('frontend.account.orders.index') }}"
                                    class="text-[12px] font-medium text-ink-soft transition-colors hover:text-accent"
                                >{{ __('My orders') }}</a>
                                <a
                                    href="{{ route('frontend.account.profile.edit') }}"
                                    class="text-[12px] font-medium text-ink-soft transition-colors hover:text-accent"
                                >{{ __('Profile') }}</a>
                            </div>
                        @else
                            <p class="text-[14.5px] font-semibold leading-tight text-ink">{{ __('Hello there!') }}</p>
                            <p class="mt-1 text-[12px] leading-relaxed text-ink-muted">
                                {{ __('Sign in to follow your orders and keep your addresses handy.') }}
                            </p>

                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <a
                                    href="{{ route('frontend.account.login') }}"
                                    class="inline-flex h-8 items-center rounded-md border border-accent bg-accent px-3 text-[11.5px] font-semibold text-white transition-colors hover:bg-accent-hover"
                                >{{ __('Log in') }}</a>
                                <a
                                    href="{{ route('frontend.account.register') }}"
                                    class="inline-flex h-8 items-center rounded-md border border-line bg-white px-3 text-[11.5px] font-semibold text-ink-soft transition-colors hover:border-accent hover:text-accent"
                                >{{ __('Create account') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        </div>

        <nav aria-label="{{ __('Categories') }}" class="px-5 pt-5">
            <div class="flex items-baseline justify-between gap-3">
                <p class="micro text-ink-muted">{{ __('Shop by category') }}</p>
                <a
                    href="{{ route('frontend.search') }}"
                    class="text-[11.5px] font-medium text-accent transition-colors hover:text-accent-hover"
                >{{ __('All products') }}</a>
            </div>

            <ul role="list" class="mt-2 flex flex-col">
                @forelse ($categories as $category)
                    @php
                        $children = $category->children->filter(fn ($child): bool => $child->isActive());
                        $icon = $category->iconUrl();
                    @endphp

                    <li>
                        @if ($children->isNotEmpty())
                            <details class="group">
                                <summary class="flex cursor-pointer list-none items-center gap-3 rounded-md py-2 pr-1 [&::-webkit-details-marker]:hidden">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md border border-line bg-white text-[12px] font-semibold text-accent">
                                        @if ($icon)
                                            <img src="{{ $icon }}" alt="" width="36" height="36" loading="lazy" decoding="async" class="h-full w-full object-contain p-1">
                                        @else
                                            {{ mb_substr($category->name, 0, 1) }}
                                        @endif
                                    </span>

                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-[13.5px] font-medium leading-tight text-ink">{{ $category->name }}</span>
                                        <span class="mt-0.5 block text-[11px] leading-none text-ink-muted">
                                            {{ trans_choice(':count subcategory|:count subcategories', $children->count()) }}
                                        </span>
                                    </span>

                                    <x-frontend.icon name="chevron" :size="15" class="text-ink-muted transition-transform duration-200 group-open:rotate-180" />
                                </summary>

                                <div class="mb-1 ml-[46px] border-l border-line pl-3">
                                    <a
                                        href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                                        class="flex items-center gap-1.5 py-1.5 text-[12.5px] font-medium text-accent"
                                    >
                                        {{ __('View all :name', ['name' => $category->name]) }}
                                        <x-frontend.icon name="arrow" :size="13" />
                                    </a>

                                    @foreach ($children as $child)
                                        <a
                                            href="{{ route('frontend.category', ['category' => $child->slug]) }}"
                                            class="block py-1.5 text-[12.5px] text-ink-soft transition-colors hover:text-accent"
                                        >{{ $child->name }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <a
                                href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                                class="group flex items-center gap-3 rounded-md py-2 pr-1 transition-colors"
                            >
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-md border border-line bg-white text-[12px] font-semibold text-accent">
                                    @if ($icon)
                                        <img src="{{ $icon }}" alt="" width="36" height="36" loading="lazy" decoding="async" class="h-full w-full object-contain p-1">
                                    @else
                                        {{ mb_substr($category->name, 0, 1) }}
                                    @endif
                                </span>

                                <span class="min-w-0 flex-1 truncate text-[13.5px] font-medium text-ink">{{ $category->name }}</span>
                                <x-frontend.icon name="chevron" :size="15" class="-rotate-90 text-ink-muted transition-transform duration-200 group-hover:translate-x-0.5" />
                            </a>
                        @endif
                    </li>
                @empty
                    <li>
                        <a
                            href="{{ route('frontend.search') }}"
                            class="group flex items-center gap-3 rounded-md py-2 pr-1 transition-colors"
                        >
                            <span class="min-w-0 flex-1 text-[13.5px] font-medium text-ink">{{ __('The catalog') }}</span>
                            <x-frontend.icon name="chevron" :size="15" class="-rotate-90 text-ink-muted" />
                        </a>
                    </li>
                @endforelse
            </ul>
        </nav>

        <section class="px-5 py-5" aria-labelledby="nav-drawer-help">
            <p id="nav-drawer-help" class="micro text-ink-muted">{{ __('Need help?') }}</p>

            <div class="mt-2 grid grid-cols-2 gap-2">
                @if (filled($phone))
                    <a
                        href="tel:{{ $digits($phone) }}"
                        class="flex flex-col gap-1.5 rounded-md border border-line bg-white p-3 transition-colors hover:border-accent"
                    >
                        <x-frontend.icon name="phone" :size="18" class="text-accent" />
                        <span class="text-[12.5px] font-semibold leading-none text-ink">{{ __('Call us') }}</span>
                        <span class="truncate text-[11px] leading-none text-ink-muted">{{ $phone }}</span>
                    </a>
                @endif

                @if (filled($whatsappDigits))
                    <a
                        href="https://wa.me/{{ $whatsappDigits }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex flex-col gap-1.5 rounded-md border border-[#1b7f4b]/30 bg-[#1b7f4b]/5 p-3 transition-colors hover:border-[#1b7f4b]"
                    >
                        <x-frontend.icon name="whatsapp" :size="18" class="text-[#1b7f4b]" />
                        <span class="text-[12.5px] font-semibold leading-none text-ink">{{ __('WhatsApp') }}</span>
                        <span class="text-[11px] leading-none text-ink-muted">{{ __('Chat now') }}</span>
                    </a>
                @endif
            </div>

            <ul role="list" class="mt-3 border-t border-line/70">
                <li class="border-b border-line/70">
                    <a href="{{ route('frontend.track-order') }}" class="store-more-row">
                        <x-frontend.icon name="route" :size="17" />
                        <span class="flex-1">{{ __('Track order') }}</span>
                        <x-frontend.icon name="chevron" :size="14" class="-rotate-90 text-ink-muted" />
                    </a>
                </li>
                <li class="border-b border-line/70">
                    <a href="{{ route('frontend.page', 'delivery-policy') }}" class="store-more-row">
                        <x-frontend.icon name="truck" :size="17" />
                        <span class="flex-1">{{ __('Delivery info') }}</span>
                        <x-frontend.icon name="chevron" :size="14" class="-rotate-90 text-ink-muted" />
                    </a>
                </li>
                <li class="border-b border-line/70">
                    <span class="store-more-row" aria-disabled="true">
                        <x-frontend.icon name="heart" :size="17" />
                        <span class="flex-1">{{ __('Wishlists') }}</span>
                        <span class="micro">{{ __('soon') }}</span>
                    </span>
                </li>
            </ul>
        </section>
    </div>
</aside>
