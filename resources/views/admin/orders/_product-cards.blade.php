@foreach ($products as $product)
    {{-- One product, one card: the photo takes most of it, the name and the price sit under
         it, and the action closes it. The card is a fixed height so the grid stays a grid
         while the picker scrolls. --}}
    <article data-product-card class="flex h-[19rem] flex-col overflow-hidden rounded-admin border border-line bg-surface">
        <div class="relative h-[70%] shrink-0 bg-canvas">
            @if (($thumbnail = $product->thumbnail()) !== null)
                <img
                    src="{{ $thumbnail->thumbUrl() }}"
                    alt=""
                    width="400"
                    height="400"
                    loading="lazy"
                    decoding="async"
                    class="size-full object-cover"
                />
            @else
                <span class="flex size-full items-center justify-center text-[12px] text-ink-muted">
                    {{ __('No photo') }}
                </span>
            @endif

            @unless ($product->in_stock)
                <span class="absolute top-2 left-2">
                    <x-admin.badge>{{ __('Out of stock') }}</x-admin.badge>
                </span>
            @endunless

            @if ($product->variants->isNotEmpty())
                {{-- The only sign before the dialog opens that this product is sold in more
                     than one version, and how many. --}}
                <span class="absolute top-2 right-2 flex items-center gap-1 rounded-admin bg-surface/90 px-1.5 py-1 text-ink-soft">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5">
                        <path d="M10 3 3 6.5 10 10l7-3.5L10 3Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M3 10.5 10 14l7-3.5M3 13.5 10 17l7-3.5" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    </svg>

                    <span class="label-micro">{{ $product->variants->count() }}</span>
                    <span class="sr-only">{{ __('Has variants') }}</span>
                </span>
            @endif
        </div>

        <div class="flex min-h-0 flex-1 flex-col gap-1 p-3">
            <p class="line-clamp-1 text-[13px] leading-snug font-medium text-ink" title="{{ $product->name }}">
                {{ $product->name }}
            </p>

            <p class="font-mono text-[13px] tabular-nums text-ink">
                {{ $product->price }}

                @if ($product->isDiscounted())
                    <span class="text-[12px] text-ink-muted line-through">{{ $product->original_price }}</span>
                @endif
            </p>

            <x-admin.button
                type="button"
                variant="secondary"
                size="sm"
                class="mt-auto w-full"
                data-add-product
                data-product-id="{{ $product->id }}"
                data-product-name="{{ $product->name }}"
                data-product-sku="{{ $product->sku }}"
                data-product-price="{{ $product->price }}"
            >
                {{ __('Add') }}
            </x-admin.button>
        </div>

        {{-- What the dialog offers when this card's Add button opens it. --}}
        @if ($product->variants->isNotEmpty())
            <template data-variant-options>
                @foreach ($product->variants as $variant)
                    <button
                        type="button"
                        data-variant-option
                        data-variant-id="{{ $variant->id }}"
                        data-variant-name="{{ $variant->label() }}"
                        data-variant-sku="{{ $variant->sku }}"
                        data-variant-price="{{ $variant->sellingPrice() }}"
                        @disabled(! $variant->in_stock)
                        class="flex w-full items-center justify-between gap-3 rounded-admin border border-line px-3 py-2.5 text-left text-[13px] text-ink transition-colors hover:border-accent hover:bg-accent-soft focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span class="min-w-0 truncate">{{ $variant->label() }}</span>

                        <span class="shrink-0 font-mono text-[12px] tabular-nums text-ink-muted">{{ $variant->sellingPrice() }}</span>
                    </button>
                @endforeach
            </template>
        @endif
    </article>
@endforeach
