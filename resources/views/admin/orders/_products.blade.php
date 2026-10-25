{{--
 | The catalog, summoned from the order form rather than parked beside it: the order is the
 | page, and a product is added when one is needed.
 |
 | The picker is a fixed-height box that scrolls its own cards, three to a row. Filtering
 | and scrolling answer where they stand — the query goes to the picker's own endpoint and
 | comes back as the cards to swap in — and it is written back into the URL, so a reload
 | returns to the same list.
 |
 | The filter's controls belong to the GET form beside the order form (a <form> inside a
 | <form> is dropped by the parser), so they reach it with `form="product-filter"`.
--}}
<dialog
    data-product-dialog
    aria-labelledby="product-dialog-title"
    class="m-auto w-[min(64rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-0 text-ink backdrop:bg-ink/40"
>
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
        <h2 id="product-dialog-title" class="text-[15px] font-semibold tracking-[-0.01em] text-ink">{{ __('Add product') }}</h2>

        <button
            type="button"
            data-product-dialog-close
            class="rounded-admin px-2 py-1 text-[13px] font-semibold text-ink-soft transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
        >
            {{ __('Done') }}
        </button>
    </div>

    <div class="space-y-4 p-4">
        {{-- One line of filters: the box gives up width before it gives up the line. --}}
        <div class="flex flex-wrap items-center gap-2">
            <x-admin.input
                form="product-filter"
                name="search"
                type="search"
                size="sm"
                class="min-w-[12rem] flex-1"
                :value="$filters['search']"
                placeholder="{{ __('Search products') }}"
                :aria-label="__('Search products')"
            />

            <x-admin.select form="product-filter" name="category" size="sm" class="min-w-[10rem] flex-1" :aria-label="__('Category')">
                <option value="">{{ __('Every category') }}</option>

                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>
                @endforeach
            </x-admin.select>

            <x-admin.select form="product-filter" name="subcategory" size="sm" class="min-w-[10rem] flex-1" :aria-label="__('Sub category')">
                <option value="">{{ __('Every sub category') }}</option>

                @foreach ($subcategories as $subcategory)
                    <option value="{{ $subcategory->id }}" @selected($filters['subcategory'] === $subcategory->id)>
                        {{ $subcategory->parent?->name }} / {{ $subcategory->name }}
                    </option>
                @endforeach
            </x-admin.select>

            <x-admin.select form="product-filter" name="subsubcategory" size="sm" class="min-w-[10rem] flex-1" :aria-label="__('Sub sub category')">
                <option value="">{{ __('Every sub sub category') }}</option>

                @foreach ($subsubcategories as $subsubcategory)
                    <option value="{{ $subsubcategory->id }}" @selected($filters['subsubcategory'] === $subsubcategory->id)>
                        {{ $subsubcategory->parent?->name }} / {{ $subsubcategory->name }}
                    </option>
                @endforeach
            </x-admin.select>

            <x-admin.button form="product-filter" type="submit" variant="secondary" size="sm" class="shrink-0">{{ __('Filter') }}</x-admin.button>
        </div>

        <div
            data-product-picker
            data-products-url="{{ route('admin.orders.products') }}"
            data-next-page="{{ $products->hasMorePages() ? 2 : '' }}"
            data-count-label="{{ __(':count products') }}"
            data-count-one-label="{{ __('1 product') }}"
            data-empty-label="{{ __('No products match this filter.') }}"
            tabindex="0"
            role="region"
            aria-label="{{ __('Products') }}"
            class="h-[26rem] overflow-y-auto rounded-admin border border-line p-3 focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-inset focus-visible:outline-none"
        >
            <div data-product-cards class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @include('admin.orders._product-cards')
            </div>

            <p data-products-empty @if ($products->isNotEmpty()) hidden @endif class="py-8 text-center text-[13px] text-ink-muted">
                {{ __('No products match this filter.') }}

                <button
                    type="button"
                    data-products-clear
                    class="ml-1 rounded-admin px-1.5 py-1 text-[13px] font-semibold text-accent underline underline-offset-2 transition-colors hover:bg-accent-soft focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                >
                    {{ __('Clear filter') }}
                </button>
            </p>

            {{-- How many products the filter found: the answer to the question just asked. --}}
            <p data-products-status role="status" aria-atomic="true" class="sr-only"></p>

            <div data-products-sentinel class="h-px" aria-hidden="true"></div>
        </div>
    </div>

    {{-- One skeleton card, at the card's own height, so the grid does not move when the
         answer lands. Animation is the only motion the console allows itself. --}}
    <template data-skeleton-template>
        <div data-skeleton class="flex h-[19rem] flex-col overflow-hidden rounded-admin border border-line bg-surface" aria-hidden="true">
            <div class="h-[70%] shrink-0 animate-pulse bg-canvas motion-reduce:animate-none"></div>

            <div class="flex flex-1 flex-col gap-2 p-3">
                <span class="h-3 w-3/4 animate-pulse rounded-admin bg-canvas motion-reduce:animate-none"></span>
                <span class="h-3 w-1/3 animate-pulse rounded-admin bg-canvas motion-reduce:animate-none"></span>
                <span class="mt-auto h-8 w-full animate-pulse rounded-admin bg-canvas motion-reduce:animate-none"></span>
            </div>
        </div>
    </template>
</dialog>

{{--
 | A product sold in more than one version cannot be added by one click, and its options do
 | not fit on a card. The dialog therefore belongs to the page, not to a card: every Add
 | button fills it from that card's own template and opens it.
--}}
<dialog
    data-variant-dialog
    aria-labelledby="variant-dialog-title"
    class="m-auto w-[min(24rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-0 text-ink backdrop:bg-ink/40"
>
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3">
        <h2 id="variant-dialog-title" data-variant-title class="truncate text-[15px] font-semibold tracking-[-0.01em] text-ink"></h2>

        <button
            type="button"
            data-variant-cancel
            class="rounded-admin px-1.5 py-1 text-[13px] font-semibold text-ink-muted transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
        >
            {{ __('Close') }}
        </button>
    </div>

    <div data-variant-list class="max-h-[60vh] space-y-1.5 overflow-y-auto p-4"></div>
</dialog>
