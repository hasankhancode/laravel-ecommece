@props(['product'])

@php
    $photo = $product->thumbnail();
    $quantity = app(\App\Frontend\Cart::class)->quantity($product);
@endphp

<article
    class="store-card group relative flex h-full cursor-pointer flex-col border border-line bg-white p-1.5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-2"
    data-product-link="{{ route('frontend.product', $product) }}"
    data-sold-out="{{ $product->in_stock ? 'false' : 'true' }}"
>
    <div class="relative mb-2.5 flex aspect-square items-center justify-center overflow-hidden sm:mb-3.5">
        @if ($photo)
            <img
                src="{{ $photo->thumbUrl() }}"
                srcset="{{ $photo->thumbUrl() }} {{ \App\Models\Product::THUMBNAIL_SIZE }}w, {{ $photo->url() }} {{ \App\Models\Product::IMAGE_SIZE }}w"
                sizes="(min-width: 1024px) 20vw, (min-width: 768px) 30vw, 50vw"
                alt="{{ $product->name }}"
                width="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                height="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-contain transition-transform duration-[420ms] ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.03] group-data-[sold-out=true]:opacity-50"
            >
        @endif

        @if ($product->isDiscounted())
            <span class="absolute right-0 top-0 z-[1] bg-[#1b7f4b] px-1.5 py-[3px] text-[10px] font-semibold leading-[1.25] text-white sm:px-2 sm:text-[10.5px] lg:text-[11px]">
                {{ __('Save :percent%', ['percent' => $product->discountPercentage()]) }}
            </span>
        @endif

        @unless ($product->in_stock)
            <span class="absolute left-0 top-0 z-[1] bg-[var(--store-muted)] px-1.5 py-[3px] text-[10px] font-semibold leading-[1.25] text-white sm:px-2 sm:text-[10.5px] lg:text-[11px]">
                {{ __('Sold out') }}
            </span>
        @endunless
    </div>

    <div class="flex flex-1 flex-col">
        <h3 class="line-clamp-2 break-words text-[12.5px] font-medium leading-[1.35] tracking-[-0.005em] text-[var(--store-ink)] sm:text-[13.5px] md:text-[14px] lg:text-[15.5px] lg:leading-[1.4]">
            <a
                href="{{ route('frontend.product', $product) }}"
                class="hover:underline hover:decoration-accent hover:underline-offset-[3px]"
            >{{ $product->name }}</a>
        </h3>

        <div class="mt-auto flex flex-col gap-2 pt-2.5 sm:gap-3 sm:pt-3">
            <x-frontend.price
                :amount="$product->price"
                :compare="$product->isDiscounted() ? $product->original_price : null"
                class="text-[15px] font-bold leading-tight tracking-[-0.01em] text-accent sm:text-[16.5px] lg:text-[19px]"
            />

            @if (($product->variants_count ?? 0) > 0)
                <a
                    href="{{ route('frontend.product', $product) }}"
                    class="flex min-h-8 w-full items-center justify-center gap-1.5 rounded-md border border-accent bg-white px-2 text-[12px] font-semibold leading-none text-accent transition-colors hover:bg-accent-hover hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:min-h-9 sm:gap-2 sm:px-3 sm:text-[13px] lg:min-h-10 lg:text-[13.5px]"
                >
                    {{ __('Choose options') }}
                </a>
            @elseif ($product->in_stock)
                <form
                    method="POST"
                    action="{{ route('frontend.cart.store') }}"
                    data-cart-form="add"
                    data-product-id="{{ $product->id }}"
                    data-product-name="{{ $product->name }}"
                    @if ($quantity > 0) style="display:none" @endif
                >
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button
                        type="submit"
                        class="flex min-h-8 w-full items-center justify-center gap-1.5 rounded-md border border-accent bg-white px-2 text-[12px] font-semibold leading-none text-accent transition-colors hover:bg-accent-hover hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:min-h-9 sm:gap-2 sm:px-3 sm:text-[13px] lg:min-h-10 lg:text-[13.5px]"
                    >
                        <x-frontend.icon name="bag" :size="16" />
                        {{ __('Add to cart') }}
                    </button>
                </form>

                <div
                    data-card-qty
                    data-product-id="{{ $product->id }}"
                    data-update-url="{{ route('frontend.cart.update', $product) }}"
                    data-quantity="{{ $quantity }}"
                    class="flex h-8 w-full items-stretch overflow-hidden rounded-md border border-accent bg-white sm:h-9 lg:h-10"
                    @if ($quantity === 0) style="display:none" @endif
                >
                    <button
                        type="button"
                        data-qty-down
                        aria-label="{{ __('Decrease quantity') }}"
                        class="flex w-9 shrink-0 items-center justify-center bg-accent text-white transition-colors hover:bg-accent-hover disabled:opacity-50 sm:w-10 lg:w-11"
                    >
                        <x-frontend.icon name="minus" :size="15" />
                    </button>
                    <span
                        data-qty-value
                        class="flex flex-1 items-center justify-center text-[12px] font-semibold leading-none text-[var(--store-ink)] [font-variant-numeric:tabular-nums] sm:text-[13px]"
                    >{{ $quantity }}</span>
                    <button
                        type="button"
                        data-qty-up
                        aria-label="{{ __('Increase quantity') }}"
                        class="flex w-9 shrink-0 items-center justify-center bg-accent text-white transition-colors hover:bg-accent-hover disabled:opacity-50 sm:w-10 lg:w-11"
                    >
                        <x-frontend.icon name="plus" :size="15" />
                    </button>
                </div>
            @else
                <p class="py-2 text-[11.5px] leading-snug text-[var(--store-muted)] sm:text-[12.5px] lg:text-[13px]">{{ __('Out of stock') }}</p>
            @endif
        </div>
    </div>
</article>

