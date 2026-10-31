@props(['lines', 'subtotal', 'count', 'suggestions'])

@if ($lines->isEmpty())
    <div class="flex min-h-[62vh] flex-col items-center justify-center px-6 text-center">
        <svg viewBox="0 0 120 120" class="h-32 w-32" fill="none" aria-hidden="true">
            <circle cx="60" cy="60" r="46" class="fill-[color-mix(in_oklab,var(--color-accent)_12%,transparent)]" />
            <path d="M30 34h9l8 38h34l7-26H42" class="stroke-accent" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
            <circle cx="53" cy="84" r="4" class="stroke-accent" stroke-width="3" />
            <circle cx="80" cy="84" r="4" class="stroke-accent" stroke-width="3" />
            <circle cx="60" cy="49" r="15" class="fill-white stroke-accent" stroke-width="3" />
            <path d="m54 43 12 12M66 43 54 55" class="stroke-accent" stroke-width="3" stroke-linecap="round" />
        </svg>

        <p class="mt-6 text-[15px] font-medium text-ink">{{ __('No items in your cart!') }}</p>
        <p class="mt-1 text-[12.5px] leading-relaxed text-ink-muted">{{ __('Browse the catalog and add something you like.') }}</p>

        <a
            href="{{ route('frontend.search') }}"
            class="mt-5 inline-flex min-h-10 items-center justify-center gap-2 bg-accent px-4 text-[12px] font-semibold uppercase tracking-[0.06em] text-white transition-colors hover:bg-accent-hover"
        >
            {{ __('Browse products') }}
            <x-frontend.icon name="arrow" :size="15" />
        </a>
    </div>
@else
    <ul role="list" class="space-y-3 pt-4">
        @foreach ($lines as $line)
            @php
                $product = $line['product'];
                $quantity = $line['quantity'];
                $photo = $product->thumbnail();
            @endphp

            <li class="flex gap-3 border-b border-line pb-3 last:border-b-0">
                <div class="h-16 w-16 shrink-0 overflow-hidden border border-line bg-white p-1">
                    @if ($photo)
                        <img
                            src="{{ $photo->thumbUrl() }}"
                            alt="{{ $product->name }}"
                            width="400"
                            height="400"
                            loading="lazy"
                            decoding="async"
                            class="h-full w-full object-contain"
                        >
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex items-start gap-2">
                        <p class="truncate text-[13.5px] leading-snug text-ink">{{ $product->name }}</p>

                        @if (filled($line['variant_name']))
                            <p class="mt-0.5 truncate text-[11.5px] text-ink-muted">{{ $line['variant_name'] }}</p>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('frontend.cart.destroy', $product) }}"
                            data-cart-form="remove"
                            class="ml-auto shrink-0"
                        >
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="variant_id" value="{{ $line['variant']?->getKey() }}">
                            <button
                                type="submit"
                                aria-label="{{ __('Remove :name', ['name' => $product->name]) }}"
                                class="text-ink-muted transition-colors hover:text-ink"
                            >
                                <x-frontend.icon name="close" :size="15" />
                            </button>
                        </form>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[12px] text-ink-muted">
                        <div class="flex items-center border border-line bg-white">
                            <form method="POST" action="{{ route('frontend.cart.update', $product) }}" data-cart-form="update">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="variant_id" value="{{ $line['variant']?->getKey() }}">
                                <input type="hidden" name="quantity" value="{{ max($quantity - 1, 0) }}">
                                <button
                                    type="submit"
                                    aria-label="{{ __('One fewer :name', ['name' => $product->name]) }}"
                                    class="flex h-7 w-7 items-center justify-center text-ink-soft transition-colors hover:bg-accent-soft"
                                >
                                    <x-frontend.icon name="minus" :size="12" />
                                </button>
                            </form>

                            <span class="w-7 text-center text-[12px] font-semibold text-ink [font-variant-numeric:tabular-nums]" aria-live="polite">
                                {{ $quantity }}
                            </span>

                            <form method="POST" action="{{ route('frontend.cart.update', $product) }}" data-cart-form="update">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="variant_id" value="{{ $line['variant']?->getKey() }}">
                                <input type="hidden" name="quantity" value="{{ min($quantity + 1, \App\Frontend\Cart::MAX_QUANTITY) }}">
                                <button
                                    type="submit"
                                    aria-label="{{ __('One more :name', ['name' => $product->name]) }}"
                                    class="flex h-7 w-7 items-center justify-center text-ink-soft transition-colors hover:bg-accent-soft disabled:opacity-40"
                                    @disabled($quantity >= \App\Frontend\Cart::MAX_QUANTITY)
                                >
                                    <x-frontend.icon name="plus" :size="12" />
                                </button>
                            </form>
                        </div>

                        <span aria-hidden="true">&times;</span>
                        <x-frontend.price :amount="$line['unit_price']" class="text-[12px] text-ink-soft" />
                        <span aria-hidden="true">=</span>
                        <x-frontend.price :amount="$line['total']" class="text-[12px] font-semibold text-ink" />
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
@endif

@if ($lines->isNotEmpty())
    <div class="mt-auto">
        @if ($suggestions->isNotEmpty())
            <div class="pt-6" data-suggest>
        <div class="flex items-center justify-between gap-4">
            <p class="text-[14px] font-semibold text-ink">{{ __('You May Also Like') }}</p>

            @if ($suggestions->count() > 2)
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        data-suggest-prev
                        aria-label="{{ __('See previous suggestions') }}"
                        class="flex h-7 w-7 items-center justify-center border border-line bg-white text-ink transition-colors hover:border-accent hover:text-accent disabled:opacity-40"
                    >
                        <x-frontend.icon name="chevron" :size="14" class="rotate-90" />
                    </button>
                    <button
                        type="button"
                        data-suggest-next
                        aria-label="{{ __('See more suggestions') }}"
                        class="flex h-7 w-7 items-center justify-center border border-line bg-white text-ink transition-colors hover:border-accent hover:text-accent disabled:opacity-40"
                    >
                        <x-frontend.icon name="chevron" :size="14" class="-rotate-90" />
                    </button>
                </div>
            @endif
        </div>

        <div data-suggest-track class="mt-3 flex gap-3 overflow-x-auto pb-1 [scrollbar-width:none]">
            @foreach ($suggestions as $product)
                @php $photo = $product->thumbnail(); @endphp

                <div data-suggest-card class="flex w-[190px] shrink-0 gap-3 border border-line bg-white p-2.5">
                    <div class="h-14 w-14 shrink-0 overflow-hidden border border-line bg-white p-1">
                        @if ($photo)
                            <img
                                src="{{ $photo->thumbUrl() }}"
                                alt="{{ $product->name }}"
                                width="400"
                                height="400"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-contain"
                            >
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="line-clamp-2 text-[12px] leading-snug text-ink">{{ $product->name }}</p>

                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <x-frontend.price :amount="$product->price" class="text-[11.5px] text-ink-soft" />

                            <form method="POST" action="{{ route('frontend.cart.store') }}" data-cart-form="add" data-product-name="{{ $product->name }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button
                                    type="submit"
                                    class="inline-flex min-h-6 items-center gap-1 border border-accent bg-accent px-2 py-0.5 text-[11px] font-semibold text-white transition-colors hover:bg-accent-hover"
                                >
                                    <x-frontend.icon name="plus" :size="10" />
                                    {{ __('Add') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
            </div>
        @endif

        <div class="sticky bottom-0 -mx-4 border-t border-line bg-white px-4 py-4">
            <div class="flex items-center justify-between">
                <span class="text-[14px] text-ink">{{ __('Total') }}:</span>
                <x-frontend.price :amount="$subtotal" class="text-[17px] font-bold text-ink" />
            </div>

            <a
                href="{{ route('frontend.checkout') }}"
                class="mt-3 flex h-11 w-full items-center justify-center bg-accent text-[12.5px] font-bold uppercase tracking-[0.08em] text-white transition-colors hover:bg-accent-hover"
            >
                {{ __('Checkout') }}
            </a>
        </div>
    </div>
@endif
