@props(['product'])

@php
    $photo = $product->thumbnail();
    $quantity = app(\App\Frontend\Cart::class)->quantity($product);
@endphp

<article
    class="store-card group relative flex h-full cursor-pointer flex-col overflow-hidden rounded-lg border border-line bg-white transition-[transform,box-shadow,border-color] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] hover:-translate-y-1 hover:border-accent/30 hover:shadow-[0_8px_24px_rgba(16,24,40,0.1)]"
    data-product-link="{{ route('frontend.product', $product) }}"
    data-sold-out="{{ $product->in_stock ? 'false' : 'true' }}"
>
    <div class="relative flex aspect-square items-center justify-center overflow-hidden bg-[#f8f8f8]">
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
                class="h-full w-full object-cover transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-105 group-data-[sold-out=true]:opacity-55"
            >
        @endif

        <div class="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between p-2 sm:p-3">
            @if ($product->isDiscounted())
                <span class="inline-flex items-center rounded-full bg-accent px-2 py-1 text-[10px] font-bold leading-none text-white sm:px-2.5 sm:text-[11px]">
                    -{{ $product->discountPercentage() }}%
                </span>
            @else
                <span></span>
            @endif

            @unless ($product->in_stock)
                <span class="inline-flex items-center rounded-full bg-[#6b7280] px-2 py-1 text-[10px] font-bold leading-none text-white sm:px-2.5 sm:text-[11px]">
                    {{ __('Sold out') }}
                </span>
            @endunless
        </div>

    </div>

    <div class="flex flex-1 flex-col p-2.5 pt-1.5 sm:p-3.5 sm:pt-2">
        <h3 class="truncate text-[12.5px] font-medium leading-[1.4] text-[var(--store-ink)] sm:text-[13px] md:text-[13.5px]">
            <a
                href="{{ route('frontend.product', $product) }}"
                class="block truncate hover:text-accent"
                title="{{ $product->name }}"
            >{{ $product->name }}</a>
        </h3>

        <div class="mt-auto flex flex-col gap-2 pt-2.5 sm:gap-2.5 sm:pt-3">
            <x-frontend.price
                :amount="$product->price"
                :compare="$product->isDiscounted() ? $product->original_price : null"
                class="text-[15px] font-bold leading-none tracking-[-0.01em] text-accent sm:text-[17px] lg:text-[19px]"
            />

            @if (($product->variants_count ?? 0) > 0)
                <a
                    href="{{ route('frontend.product', $product) }}"
                    class="group/btn flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-accent px-3 text-[12px] font-semibold leading-none text-white transition-colors hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:h-10 sm:text-[13px]"
                >
                    <x-frontend.icon name="bag" :size="16" />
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
                        class="group/btn flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-accent px-3 text-[12px] font-semibold leading-none text-white transition-colors hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:h-10 sm:text-[13px]"
                    >
                        <x-frontend.icon name="bag" :size="16" />
                        <span aria-hidden="true">{{ __('Add to cart') }}</span>
                        <span class="sr-only">{{ __('Add :product to cart', ['product' => $product->name]) }}</span>
                    </button>
                </form>

                <div
                    data-card-qty
                    data-product-id="{{ $product->id }}"
                    data-update-url="{{ route('frontend.cart.update', $product) }}"
                    data-quantity="{{ $quantity }}"
                    class="flex h-9 w-full items-stretch overflow-hidden rounded-lg border border-accent bg-white sm:h-10"
                    @if ($quantity === 0) style="display:none" @endif
                >
                    <button
                        type="button"
                        data-qty-down
                        aria-label="{{ __('Decrease quantity') }}"
                        class="flex w-10 shrink-0 items-center justify-center bg-accent text-white transition-colors hover:bg-accent-hover disabled:opacity-50 sm:w-11"
                    >
                        <x-frontend.icon name="minus" :size="15" />
                    </button>
                    <span
                        data-qty-value
                        class="flex flex-1 items-center justify-center text-[12.5px] font-semibold leading-none text-[var(--store-ink)] [font-variant-numeric:tabular-nums] sm:text-[13.5px]"
                    >{{ $quantity }}</span>
                    <button
                        type="button"
                        data-qty-up
                        aria-label="{{ __('Increase quantity') }}"
                        class="flex w-10 shrink-0 items-center justify-center bg-accent text-white transition-colors hover:bg-accent-hover disabled:opacity-50 sm:w-11"
                    >
                        <x-frontend.icon name="plus" :size="15" />
                    </button>
                </div>
            @else
                <p class="flex h-9 w-full items-center justify-center rounded-lg border border-dashed border-[var(--store-muted)] bg-[#f9fafb] px-3 text-[12px] font-semibold leading-none text-[var(--store-muted)] sm:h-10 sm:text-[13px]">
                    {{ __('Out of stock') }}
                </p>
            @endif
        </div>
    </div>
</article>
