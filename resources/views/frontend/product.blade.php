@php
    $images = $product->images;
    $cover = $images->first();
    $cartQuantity = $quantity;
    $variants = $product->variants;
    $canBuy = $product->in_stock && ($variants->isEmpty() || $variants->contains(fn ($variant): bool => $variant->in_stock));
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $phone = $settings->contact_phone;
    $whatsapp = $settings->whatsapp_number ?: $phone;
    $waText = rawurlencode(__('Hello, I would like to order :name', ['name' => $product->name]).' — '.route('frontend.product', $product));

    $summary = trim(html_entity_decode((string) $product->short_description, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    if ($summary === '' || preg_match('/[.!?]$/', $summary) !== 1) {
        $plain = trim(preg_replace(
            '/\s+/',
            ' ',
            html_entity_decode(strip_tags((string) $product->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        ) ?? '');
        $first = \Illuminate\Support\Str::before($plain, '. ');
        $summary = $first !== $plain ? $first.'.' : \Illuminate\Support\Str::limit($plain, 180);
    }
@endphp

<x-layouts.frontend :title="$product->name" :description="$product->short_description">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-4 pb-24 sm:px-5 sm:pt-5 sm:pb-10 lg:px-10 lg:pt-7 lg:pb-12">
        <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1.5 text-[12px] text-ink-muted">
            <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span aria-hidden="true">/</span>
            @if ($product->category !== null)
                <a
                    href="{{ route('frontend.category', ['category' => $product->category->slug]) }}"
                    class="transition-colors hover:text-accent"
                >{{ $product->category->path() }}</a>
                <span aria-hidden="true">/</span>
            @endif
            <span class="min-w-0 flex-1 truncate text-ink">{{ $product->name }}</span>
        </nav>

        <div data-product-hero class="mt-4 grid min-w-0 gap-5 border border-line bg-white p-4 sm:mt-5 sm:p-5 md:gap-8 lg:grid-cols-[minmax(0,1.08fr)_minmax(0,0.92fr)] lg:items-start lg:gap-10 lg:p-7">
            <div
                class="mx-auto w-full min-w-0 max-w-[760px] overflow-hidden lg:max-w-none {{ $images->count() > 1 ? 'grid grid-cols-[52px_minmax(0,1fr)] items-start gap-2 sm:grid-cols-[68px_minmax(0,1fr)] sm:gap-3' : 'block' }}"
                data-gallery
            >
                @if ($images->count() > 1)
                    <div class="swiper h-full min-h-0 w-full" data-gallery-swiper>
                        <div class="swiper-wrapper">
                            @foreach ($images as $image)
                                <div class="swiper-slide h-auto! w-full!">
                                    <button
                                        type="button"
                                        data-gallery-thumb
                                        data-src="{{ $image->url() }}"
                                        data-alt="{{ $product->name }}"
                                        aria-label="{{ __('Show photo :number', ['number' => $loop->iteration]) }}"
                                        aria-current="{{ $loop->first ? 'true' : 'false' }}"
                                        class="block aspect-square w-full overflow-hidden border border-line bg-white p-1 transition-colors hover:border-accent aria-[current=true]:border-accent aria-[current=true]:ring-1 aria-[current=true]:ring-accent"
                                    >
                                        <img
                                            src="{{ $image->thumbUrl() }}"
                                            alt=""
                                            width="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                                            height="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-contain"
                                        >
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="relative aspect-square w-full min-w-0 overflow-hidden border border-line bg-[#f8f8f8]">
                    @if ($cover !== null)
                        <div class="swiper h-full min-h-0 w-full min-w-0" data-gallery-main-swiper>
                            <div class="swiper-wrapper">
                                @foreach ($images as $image)
                                    <div class="swiper-slide flex items-center justify-center">
                                        <img
                                            src="{{ $image->url() }}"
                                            srcset="{{ $image->thumbUrl() }} {{ \App\Models\Product::THUMBNAIL_SIZE }}w, {{ $image->url() }} {{ \App\Models\Product::IMAGE_SIZE }}w"
                                            sizes="(min-width: 1024px) 45vw, (min-width: 768px) 45vw, 92vw"
                                            alt="{{ $product->name }}"
                                            width="{{ \App\Models\Product::IMAGE_SIZE }}"
                                            height="{{ \App\Models\Product::IMAGE_SIZE }}"
                                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                            decoding="async"
                                            data-zoomable
                                            class="h-full w-full cursor-zoom-in object-cover medium-zoom-image"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <span class="pointer-events-none absolute right-3 bottom-3 z-[2] bg-ink/70 px-2.5 py-1 text-[10.5px] font-medium leading-none text-white">
                            {{ __('Click to zoom') }}
                        </span>
                    @else
                        <span class="flex h-full items-center justify-center text-[14px] text-ink-muted">{{ __('No photo yet') }}</span>
                    @endif

                    @if ($images->count() > 1)
                        <button
                            type="button"
                            data-gallery-prev
                            aria-label="{{ __('Previous photo') }}"
                            class="absolute top-1/2 left-2 z-[3] inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center border border-line bg-white/95 text-ink transition-colors hover:border-accent hover:text-accent disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-line disabled:hover:text-ink"
                        >
                            <x-frontend.icon name="chevron" :size="17" class="rotate-90" />
                        </button>

                        <button
                            type="button"
                            data-gallery-next
                            aria-label="{{ __('Next photo') }}"
                            class="absolute top-1/2 right-2 z-[3] inline-flex h-9 w-9 -translate-y-1/2 items-center justify-center border border-line bg-white/95 text-ink transition-colors hover:border-accent hover:text-accent disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-line disabled:hover:text-ink"
                        >
                            <x-frontend.icon name="chevron" :size="17" class="-rotate-90" />
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex h-full min-w-0 flex-col lg:sticky lg:top-24">
                <h1 class="text-[24px] font-semibold leading-[1.25] tracking-[-0.01em] text-[var(--store-ink)] sm:text-[30px] lg:text-[36px]">
                    {{ $product->name }}
                </h1>

                <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <x-frontend.price
                        :amount="$product->price"
                        :compare="$product->isDiscounted() ? $product->original_price : null"
                        data-product-price
                        class="text-[26px] font-bold leading-none tracking-[-0.01em] text-accent sm:text-[30px]"
                    />

                    @if ($product->isDiscounted())
                        <span class="inline-flex items-center bg-[#1b7f4b] px-2 py-1 text-[10.5px] font-semibold leading-none text-white">
                            {{ __('Save :percent%', ['percent' => $product->discountPercentage()]) }}
                        </span>
                    @endif

                    <span @class([
                        'inline-flex items-center gap-1.5 border px-2 py-1 text-[10.5px] font-semibold leading-none',
                        'border-[#1b7f4b]/30 bg-[#1b7f4b]/8 text-[#1b7f4b]' => $product->in_stock,
                        'border-ink/15 bg-ink/5 text-ink-muted' => ! $product->in_stock,
                    ])>
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-[#1b7f4b]' => $product->in_stock,
                            'bg-ink-muted' => ! $product->in_stock,
                        ]) aria-hidden="true"></span>
                        {{ $product->in_stock ? __('In stock') : __('Out of stock') }}
                    </span>
                </div>

                @if (filled($summary))
                    <p class="mt-4 max-w-[56ch] text-[14px] leading-[1.75] text-ink-soft">
                        {{ $summary }}
                    </p>
                @endif

                @if ($product->free_delivery)
                    <p class="mt-3 inline-flex items-center gap-2 text-[12px] font-semibold text-[#1b7f4b]">
                        <x-frontend.icon name="truck" :size="16" />
                        {{ __('Free delivery on this item') }}
                    </p>
                @endif

                <form
                    id="product-buy-form"
                    method="POST"
                    action="{{ route('frontend.cart.store') }}"
                    data-cart-form="add"
                    data-product-id="{{ $product->id }}"
                    data-product-name="{{ $product->name }}"
                    class="mt-5"
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($variants->isNotEmpty())
                        <div class="mb-4" data-variant-picker>
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-[12px] font-semibold text-ink-soft">{{ __('Choose an option') }}</span>
                                @unless ($canBuy)
                                    <span class="text-[11.5px] font-medium text-[#b42318]">{{ __('All options are sold out') }}</span>
                                @endunless
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-2">
                                @foreach ($variants as $variant)
                                    <label class="relative">
                                        <input
                                            type="radio"
                                            name="variant_id"
                                            value="{{ $variant->getKey() }}"
                                            data-variant-price="{{ $variant->sellingPrice() }}"
                                            data-variant-compare="{{ $variant->price === null && $product->isDiscounted() ? $product->original_price : '' }}"
                                            @disabled(! $variant->in_stock)
                                            class="peer sr-only"
                                        >
                                        <span class="flex cursor-pointer items-center gap-2 border border-line bg-white px-3 py-2 text-[12.5px] font-medium text-ink-soft transition-colors peer-checked:border-accent peer-checked:bg-accent-soft peer-checked:text-accent peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent peer-disabled:cursor-not-allowed peer-disabled:opacity-45">
                                            {{ $variant->label() }}
                                            <span class="text-[11.5px] font-semibold text-ink">৳{{ number_format((float) $variant->sellingPrice(), fmod((float) $variant->sellingPrice(), 1.0) === 0.0 ? 0 : 2) }}</span>
                                            @unless ($variant->in_stock)
                                                <span class="text-[10px] font-semibold text-ink-muted">{{ __('Sold out') }}</span>
                                            @endunless
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <p class="mt-1.5 text-[11.5px] text-ink-muted">{{ __('Pick an option before adding to cart.') }}</p>
                        </div>
                    @endif

                    <div class="flex items-center gap-3">
                        <span class="text-[12px] font-semibold text-ink-soft">{{ __('Quantity') }}</span>

                        <div
                            class="inline-flex items-stretch overflow-hidden border border-line bg-white"
                            data-detail-stepper
                        >
                            <button
                                type="button"
                                data-detail-down
                                aria-label="{{ __('Decrease quantity') }}"
                                class="flex w-10 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
                            >
                                <x-frontend.icon name="minus" :size="15" />
                            </button>
                            <input
                                type="number"
                                name="quantity"
                                data-detail-qty
                                value="1"
                                min="1"
                                max="{{ \App\Frontend\Cart::MAX_QUANTITY }}"
                                inputmode="numeric"
                                readonly
                                aria-label="{{ __('Quantity') }}"
                                class="h-11 w-12 cursor-default border-0 bg-transparent p-0 text-center text-[13.5px] font-semibold text-ink outline-none [appearance:textfield] [font-variant-numeric:tabular-nums]"
                            >
                            <button
                                type="button"
                                data-detail-up
                                aria-label="{{ __('Increase quantity') }}"
                                class="flex w-10 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
                            >
                                <x-frontend.icon name="plus" :size="15" />
                            </button>
                        </div>

                        @if ($cartQuantity > 0)
                            <span class="text-[11.5px] text-ink-muted">
                                {{ __(':count already in your bag', ['count' => $cartQuantity]) }}
                            </span>
                        @endif
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <button
                            type="submit"
                            @disabled(! $canBuy)
                            class="inline-flex min-h-12 items-center justify-center gap-2 border-2 border-accent bg-white px-4 text-[13px] font-bold uppercase tracking-[0.06em] text-accent transition-[background-color,color,border-color,transform] duration-150 hover:bg-accent hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-frontend.icon name="bag" :size="18" />
                            {{ __('Add to cart') }}
                        </button>

                        <button
                            type="submit"
                            name="redirect"
                            value="checkout"
                            data-go-checkout
                            data-checkout-url="{{ route('frontend.checkout') }}"
                            data-cart-submit
                            data-busy-on-accent
                            @disabled(! $canBuy)
                            class="buy-now-shake inline-flex min-h-12 items-center justify-center gap-2 bg-accent px-4 text-[13px] font-bold uppercase tracking-[0.06em] text-white shadow-[0_4px_14px_rgba(16,24,40,0.12)] transition-[background-color,transform,box-shadow] duration-150 hover:-translate-y-0.5 hover:bg-accent-hover hover:shadow-[0_8px_20px_rgba(16,24,40,0.18)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:translate-y-0 active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-frontend.icon name="arrow" :size="18" />
                            {{ __('Buy now') }}
                        </button>
                    </div>
                </form>

                @if (filled($whatsapp) || filled($phone))
                    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line pt-4">
                        <span class="text-[12px] text-ink-muted">{{ __('Need help?') }}</span>

                        @if (filled($whatsapp))
                            <a
                                href="https://wa.me/{{ $digits($whatsapp) }}?text={{ $waText }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-8 items-center gap-1.5 text-[12.5px] font-semibold text-[#1b7f4b] underline-offset-4 transition-colors hover:text-[#14663c] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1b7f4b]"
                            >
                                <x-frontend.icon name="whatsapp" :size="16" />
                                {{ __('Order on WhatsApp') }}
                            </a>
                        @endif

                        @if (filled($phone))
                            <a
                                href="tel:{{ $digits($phone) }}"
                                class="inline-flex min-h-8 items-center gap-1.5 text-[12.5px] font-semibold text-ink underline-offset-4 transition-colors hover:text-accent hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                            >
                                <x-frontend.icon name="phone" :size="15" />
                                {{ __('Call :phone', ['phone' => $phone]) }}
                            </a>
                        @endif
                    </div>
                @endif

                <div class="mt-5 grid grid-cols-3 gap-2 border-t border-line pt-4 text-center">
                    <div class="flex flex-col items-center gap-1.5">
                        <x-frontend.icon name="bag" :size="18" class="text-accent" />
                        <span class="text-[10.5px] leading-tight text-ink-soft">{{ __('Cash on delivery') }}</span>
                    </div>

                    <div class="flex flex-col items-center gap-1.5 border-x border-line">
                        <x-frontend.icon name="truck" :size="18" class="text-accent" />
                        <span class="text-[10.5px] leading-tight text-ink-soft">{{ $product->free_delivery ? __('Free delivery') : __('1–3 day delivery') }}</span>
                    </div>

                    <div class="flex flex-col items-center gap-1.5">
                        <x-frontend.icon name="shield" :size="18" class="text-accent" />
                        <span class="text-[10.5px] leading-tight text-ink-soft">{{ __('Easy return') }}</span>
                    </div>
                </div>

                <p class="mt-3 text-center text-[11px] leading-relaxed text-ink-muted">
                    {{ __('Delivery charge is shown before you confirm.') }}
                </p>
            </div>
        </div>

        <div class="mt-5 divide-y divide-line border border-line bg-white">
            @if (filled($product->description))
                <details class="group/detail">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-4 text-[13.5px] font-semibold text-ink sm:px-6">
                        <span id="product-description">{{ __('Description') }}</span>
                        <x-frontend.icon name="chevron" :size="18" class="transition-transform duration-200 group-open/detail:rotate-180" />
                    </summary>

                    <div class="border-t border-line px-4 py-5 sm:px-6">
                        <div class="max-w-[78ch] text-[14.5px] leading-[1.85] text-ink-soft [&_a]:text-accent [&_a]:underline [&_a]:underline-offset-2 [&_li]:mb-1.5 [&_ol]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:font-semibold [&_strong]:text-ink [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-5">
                            {!! $product->description !!}
                        </div>

                        @if ($product->category !== null)
                            <a
                                href="{{ route('frontend.category', ['category' => $product->category->slug]) }}"
                                class="mt-4 inline-flex items-center gap-1.5 text-[12px] font-semibold text-accent underline-offset-4 transition-colors hover:text-accent-hover hover:underline"
                            >
                                {{ __('More in :category', ['category' => \Illuminate\Support\Str::ucfirst($product->category->name)]) }}
                                <x-frontend.icon name="arrow" :size="14" />
                            </a>
                        @endif
                    </div>
                </details>
            @endif

            <details class="group/detail">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-4 text-[13.5px] font-semibold text-ink sm:px-6">
                    <span>{{ __('Delivery & returns') }}</span>
                    <x-frontend.icon name="chevron" :size="18" class="transition-transform duration-200 group-open/detail:rotate-180" />
                </summary>

                <div class="border-t border-line px-4 py-5 sm:px-6">
                    <div class="grid gap-4 text-[13.5px] leading-relaxed text-ink-soft sm:grid-cols-2">
                        <div class="flex items-start gap-3">
                            <x-frontend.icon name="truck" :size="20" class="mt-0.5 text-accent" />
                            <div>
                                <p class="font-semibold text-ink">{{ __('Delivery') }}</p>
                                <p class="mt-1">{{ __('Dhaka and nearby areas usually receive orders within 1–3 working days.') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <x-frontend.icon name="shield" :size="20" class="mt-0.5 text-accent" />
                            <div>
                                <p class="font-semibold text-ink">{{ __('Returns') }}</p>
                                <p class="mt-1">{{ __('Report damaged or wrong items within 24 hours of delivery.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-line pt-4 text-[12.5px] font-semibold text-accent">
                        <a href="{{ route('frontend.page', 'delivery-policy') }}" class="hover:underline hover:underline-offset-4">{{ __('Delivery policy') }}</a>
                        <a href="{{ route('frontend.page', 'return-policy') }}" class="hover:underline hover:underline-offset-4">{{ __('Return policy') }}</a>
                    </div>
                </div>
            </details>

            @if (filled($whatsapp) || filled($phone))
                <details class="group/detail">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-4 text-[13.5px] font-semibold text-ink sm:px-6">
                        <span>{{ __('Order by phone') }}</span>
                        <x-frontend.icon name="chevron" :size="18" class="transition-transform duration-200 group-open/detail:rotate-180" />
                    </summary>

                    <div class="space-y-2 border-t border-line px-4 py-5 text-[13.5px] text-ink-soft sm:px-6">
                        @if (filled($whatsapp))
                            <p>
                                {{ __('WhatsApp') }}:
                                <a href="https://wa.me/{{ $digits($whatsapp) }}?text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-accent hover:underline hover:underline-offset-4">{{ $whatsapp }}</a>
                            </p>
                        @endif

                        @if (filled($phone))
                            <p>
                                {{ __('Call') }}:
                                <a href="tel:{{ $digits($phone) }}" class="font-semibold text-accent hover:underline hover:underline-offset-4">{{ $phone }}</a>
                            </p>
                        @endif
                    </div>
                </details>
            @endif
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-8 lg:mt-10" aria-labelledby="related-products">
                <div class="flex items-end justify-between gap-4 border-b border-line pb-3">
                    <h2 id="related-products" class="font-display text-[22px] font-medium leading-tight tracking-[-0.01em] text-[var(--store-ink)] sm:text-[26px]">
                        {{ __('Related Products') }}
                    </h2>

                    <a
                        href="{{ $product->category !== null ? route('frontend.category', ['category' => $product->category->slug]) : route('frontend.search') }}"
                        class="inline-flex shrink-0 items-center gap-1.5 text-[12.5px] font-semibold text-accent transition-colors hover:text-accent-hover hover:underline hover:underline-offset-4"
                    >
                        {{ __('View all') }}
                        <x-frontend.icon name="arrow" :size="14" />
                    </a>
                </div>

                <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($related as $relatedProduct)
                        <x-frontend.product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </section>
        @else
            <p class="mt-8 px-1 text-[13.5px] text-ink-muted lg:mt-10">{{ __('No related product found') }}</p>
        @endif
    </section>

    @if ($cover !== null)
        <div
            data-product-bar
            data-open="false"
            class="fixed inset-x-0 bottom-0 z-40 translate-y-full border-t border-line bg-white shadow-[0_-4px_16px_rgba(16,24,40,0.08)] transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:translate-y-0 md:hidden"
            style="padding-bottom: env(safe-area-inset-bottom)"
        >
            <div class="flex items-center gap-3 px-3 py-2">
                <img
                    src="{{ $cover->thumbUrl() }}"
                    alt=""
                    width="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                    height="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                    class="h-10 w-10 shrink-0 border border-line bg-white object-contain p-0.5"
                >

                <div class="min-w-0 flex-1">
                    <p class="truncate text-[12.5px] font-semibold leading-tight text-ink">{{ $product->name }}</p>
                    <p class="mt-0.5 text-[12px] font-semibold leading-none text-accent">
                        ৳{{ number_format((float) $product->price, fmod((float) $product->price, 1.0) === 0.0 ? 0 : 2) }}
                    </p>
                </div>

                <button
                    type="submit"
                    form="product-buy-form"
                    name="redirect"
                    value="checkout"
                    data-go-checkout
                    data-checkout-url="{{ route('frontend.checkout') }}"
                    data-cart-submit
                    data-busy-on-accent
                    @disabled(! $canBuy)
                    class="inline-flex min-h-9 shrink-0 items-center justify-center gap-1.5 bg-accent px-3 text-[12px] font-semibold uppercase tracking-[0.06em] text-white transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <x-frontend.icon name="arrow" :size="15" />
                    {{ __('Buy now') }}
                </button>
            </div>
        </div>
    @endif
</x-layouts.frontend>
