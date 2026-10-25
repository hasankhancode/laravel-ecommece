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
@endphp

<x-layouts.frontend :title="$product->name" :description="$product->short_description">
    <section class="mx-auto w-full max-w-[1440px] px-0 pt-2 pb-24 sm:px-5 sm:pt-3 sm:pb-10 lg:px-10 lg:pt-5 lg:pb-10">
        <nav aria-label="{{ __('Breadcrumb') }}" class="flex flex-wrap items-center gap-1 px-3 text-[12px] text-ink-muted sm:px-0">
            <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span aria-hidden="true">/</span>
            @if ($product->category !== null)
                <a
                    href="{{ route('frontend.category', ['category' => $product->category->slug]) }}"
                    class="transition-colors hover:text-accent"
                >{{ $product->category->path() }}</a>
                <span aria-hidden="true">/</span>
            @endif
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div data-product-hero class="mt-2 grid min-w-0 gap-6 rounded-none border-y border-line bg-white p-4 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:mt-3 sm:rounded-md sm:border sm:p-5 md:gap-8 xl:grid-cols-2 xl:items-stretch xl:gap-12 xl:p-7">
            <div
                class="mx-auto w-full min-w-0 max-w-[720px] overflow-hidden xl:max-w-none {{ $images->count() > 1 ? 'grid grid-cols-[52px_minmax(0,1fr)] items-start gap-2 sm:grid-cols-[64px_minmax(0,1fr)] sm:gap-3' : 'block' }}"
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
                                        class="block aspect-square w-full overflow-hidden rounded border border-line bg-white p-1 transition-colors hover:border-accent aria-[current=true]:border-accent aria-[current=true]:ring-1 aria-[current=true]:ring-accent"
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

                <div class="relative aspect-square w-full min-w-0 overflow-hidden rounded-md border border-line bg-white">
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
                                            class="h-full w-full cursor-zoom-in object-contain medium-zoom-image"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <span class="pointer-events-none absolute right-3 bottom-3 z-[2] rounded-full bg-ink/70 px-2.5 py-1 text-[10.5px] font-medium leading-none text-white">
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
                            class="absolute top-1/2 left-2 z-[3] inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white/90 text-ink transition-colors hover:border-accent hover:text-accent disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-line disabled:hover:text-ink"
                        >
                            <x-frontend.icon name="chevron" :size="16" class="rotate-90" />
                        </button>

                        <button
                            type="button"
                            data-gallery-next
                            aria-label="{{ __('Next photo') }}"
                            class="absolute top-1/2 right-2 z-[3] inline-flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-white/90 text-ink transition-colors hover:border-accent hover:text-accent disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-line disabled:hover:text-ink"
                        >
                            <x-frontend.icon name="chevron" :size="16" class="-rotate-90" />
                        </button>
                    @endif
                </div>
            </div>

            <div class="flex h-full min-w-0 flex-col xl:sticky xl:top-24">
                <h1 class="text-[21px] font-semibold leading-[1.28] tracking-[-0.02em] text-[var(--store-ink)] sm:text-[25px] lg:text-[30px]">
                    {{ $product->name }}
                </h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-2">
                    <x-frontend.price
                        :amount="$product->price"
                        :compare="$product->isDiscounted() ? $product->original_price : null"
                        data-product-price
                        class="text-[23px] font-bold leading-none tracking-[-0.01em] text-accent sm:text-[26px]"
                    />

                    <span @class([
                        'rounded-full px-2 py-0.5 text-[10.5px] font-semibold leading-none',
                        'bg-[#1b7f4b]/10 text-[#1b7f4b]' => $product->in_stock,
                        'bg-ink/5 text-ink-muted' => ! $product->in_stock,
                    ])>
                        {{ $product->in_stock ? __('In stock') : __('Out of stock') }}
                    </span>

                    @if ($product->isDiscounted())
                        <span class="rounded-full bg-[#1b7f4b] px-2 py-0.5 text-[10.5px] font-semibold leading-none text-white">
                            {{ __('Save :percent%', ['percent' => $product->discountPercentage()]) }}
                        </span>
                    @endif
                </div>

                @if (filled($product->short_description))
                    <p class="mt-4 max-w-[54ch] text-[14px] leading-[1.7] text-ink-soft">
                        {{ $product->short_description }}
                    </p>
                @endif

                @if ($product->free_delivery)
                    <p class="mt-3 inline-flex items-center gap-2 text-[12px] font-medium text-[#1b7f4b]">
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
                    class="mt-4"
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($variants->isNotEmpty())
                        <div class="mb-3" data-variant-picker>
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-[12.5px] font-medium text-ink-soft">{{ __('Choose an option') }}</span>
                                @unless ($canBuy)
                                    <span class="text-[11.5px] font-medium text-[#b42318]">{{ __('All options are sold out') }}</span>
                                @endunless
                            </div>

                            <div class="mt-2 flex flex-wrap gap-2">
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
                                        <span class="flex cursor-pointer items-center gap-2 rounded-md border border-line bg-white px-3 py-2 text-[12.5px] font-medium text-ink-soft transition-colors peer-checked:border-accent peer-checked:bg-accent-soft peer-checked:text-accent peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-accent peer-disabled:cursor-not-allowed peer-disabled:opacity-45">
                                            {{ $variant->label() }}
                                            <span class="text-[11.5px] font-semibold text-ink">৳{{ number_format((float) $variant->sellingPrice(), fmod((float) $variant->sellingPrice(), 1.0) === 0.0 ? 0 : 2) }}</span>
                                            @unless ($variant->in_stock)
                                                <span class="text-[10px] font-semibold uppercase tracking-[0.05em]">{{ __('Sold out') }}</span>
                                            @endunless
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <p class="mt-1.5 text-[11.5px] text-ink-muted">{{ __('Pick an option before adding to cart.') }}</p>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-[12.5px] font-medium text-ink-soft">{{ __('Quantity') }}</span>

                        <div
                            class="inline-flex items-stretch overflow-hidden rounded-md border border-line bg-white"
                            data-detail-stepper
                        >
                            <button
                                type="button"
                                data-detail-down
                                aria-label="{{ __('Decrease quantity') }}"
                                class="flex w-9 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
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
                                class="h-10 w-11 cursor-default border-0 bg-transparent p-0 text-center text-[13.5px] font-semibold text-ink outline-none [appearance:textfield] [font-variant-numeric:tabular-nums]"
                            >
                            <button
                                type="button"
                                data-detail-up
                                aria-label="{{ __('Increase quantity') }}"
                                class="flex w-9 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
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

                    <div class="mt-2.5 grid grid-cols-2 gap-3">
                        <button
                            type="submit"
                            @disabled(! $canBuy)
                            class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md border border-accent bg-white px-3 text-[12.5px] font-semibold text-accent transition-[background-color,color,border-color,transform] duration-150 hover:bg-accent hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 sm:px-4 sm:text-[13px]"
                        >
                            <x-frontend.icon name="bag" :size="16" />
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
                            class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-md border border-accent bg-accent px-3 text-[12.5px] font-semibold text-white shadow-sm transition-[background-color,color,border-color,transform] duration-150 hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 sm:px-4 sm:text-[13px]"
                        >
                            <x-frontend.icon name="arrow" :size="16" />
                            {{ __('Buy now') }}
                        </button>
                    </div>
                </form>

                @if (filled($whatsapp) || filled($phone))
                    <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line pt-3.5">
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

                @if ($product->category !== null)
                    <a
                        href="{{ route('frontend.category', ['category' => $product->category->slug]) }}"
                        class="mt-4 flex items-center justify-between gap-3 border-t border-line pt-3.5 text-ink-soft transition-colors hover:text-accent"
                    >
                        <span>
                            <span class="block text-[11px] text-ink-muted">{{ __('More in') }}</span>
                            <span class="mt-0.5 block text-[13px] font-semibold text-ink first-letter:uppercase">{{ $product->category->name }}</span>
                        </span>

                        <x-frontend.icon name="arrow" :size="15" />
                    </a>
                @endif

                <p class="mt-2 mb-6 max-w-[46ch] text-[11.5px] leading-[1.65] text-ink-muted">
                    {{ __('Delivery charge is shown before you confirm. Pay cash when your order arrives.') }}
                </p>

                <dl class="mt-0 grid grid-cols-2 gap-x-6 gap-y-4 border-t border-line pt-4 xl:mt-auto">
                    <div>
                        <dt class="text-[11px] text-ink-muted">{{ __('Product code') }}</dt>
                        <dd class="mt-1 text-[12.5px] font-medium text-ink">{{ $product->sku ?: __('Not assigned') }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] text-ink-muted">{{ __('Ordering') }}</dt>
                        <dd class="mt-1 text-[12.5px] font-medium text-ink">{{ filled($whatsapp) || filled($phone) ? __('Online or by phone') : __('Online') }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] text-ink-muted">{{ __('Payment') }}</dt>
                        <dd class="mt-1 text-[12.5px] font-medium text-ink">{{ __('Cash on delivery') }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] text-ink-muted">{{ __('Delivery') }}</dt>
                        <dd class="mt-1 text-[12.5px] font-medium text-ink">{{ $product->free_delivery ? __('Free on this item') : __('Calculated at checkout') }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        @if (filled($product->description))
            <section class="mt-6 overflow-hidden rounded-none border-y border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:rounded-md sm:border sm:p-6 lg:mt-8 lg:p-8" aria-labelledby="product-description">
                <div class="grid gap-5 xl:grid-cols-[240px_minmax(0,1fr)] xl:gap-10">
                    <div>
                        <h2 id="product-description" class="display text-[24px] leading-tight text-[var(--store-ink)] lg:text-[28px]">
                            {{ __('Description') }}
                        </h2>

                        @if ($product->category !== null)
                            <a
                                href="{{ route('frontend.category', ['category' => $product->category->slug]) }}"
                                class="mt-3 inline-flex items-center gap-1.5 text-[12px] font-semibold text-accent underline-offset-4 transition-colors hover:text-accent-hover hover:underline"
                            >
                                {{ __('More in :category', ['category' => \Illuminate\Support\Str::ucfirst($product->category->name)]) }}
                                <x-frontend.icon name="arrow" :size="14" />
                            </a>
                        @endif
                    </div>

                    <div class="border-t border-line pt-5 xl:border-t-0 xl:border-l xl:pl-8 xl:pt-0">
                        <div class="max-w-[70ch] text-[14.5px] leading-[1.85] text-ink-soft [&_a]:text-accent [&_a]:underline [&_a]:underline-offset-2 [&_li]:mb-1.5 [&_ol]:mb-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-3 [&_p:last-child]:mb-0 [&_strong]:font-semibold [&_strong]:text-ink [&_ul]:mb-3 [&_ul]:list-disc [&_ul]:pl-5">
                            {!! $product->description !!}
                        </div>
                    </div>
                </div>
            </section>
        @endif

        @if ($related->isNotEmpty())
            <section class="mt-6 px-3 sm:px-0 lg:mt-8" aria-labelledby="related-products">
                <x-frontend.section-heading
                    id="related-products"
                    :title="__('Related Products')"
                    :href="$product->category !== null ? route('frontend.category', ['category' => $product->category->slug]) : route('frontend.search')"
                    :link-label="__('View all')"
                />

                <div class="mt-5 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-5">
                    @foreach ($related as $relatedProduct)
                        <x-frontend.product-card :product="$relatedProduct" />
                    @endforeach
                </div>
            </section>
        @else
            <p class="mt-6 px-3 text-[13.5px] text-ink-muted sm:px-0 lg:mt-8">{{ __('No related product found') }}</p>
        @endif
    </section>

    @if ($cover !== null)
        <div
            data-product-bar
            data-open="false"
            class="fixed inset-x-0 bottom-0 z-40 translate-y-full border-t border-line bg-white/95 shadow-[0_-4px_16px_rgba(16,24,40,0.08)] backdrop-blur transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:translate-y-0 md:hidden"
            style="padding-bottom: env(safe-area-inset-bottom)"
        >
            <div class="flex items-center gap-3 px-3 py-2">
                <img
                    src="{{ $cover->thumbUrl() }}"
                    alt=""
                    width="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                    height="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                    class="h-10 w-10 shrink-0 rounded border border-line bg-white object-contain p-0.5"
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
                    class="inline-flex min-h-9 shrink-0 items-center justify-center gap-1.5 rounded-md border border-accent bg-accent px-3 text-[12px] font-semibold text-white shadow-sm transition-colors hover:bg-accent-hover disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <x-frontend.icon name="arrow" :size="15" />
                    {{ __('Buy now') }}
                </button>
            </div>
        </div>
    @endif
</x-layouts.frontend>
