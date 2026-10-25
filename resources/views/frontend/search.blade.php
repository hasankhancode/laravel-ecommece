@php
    $title = $heading ?? __('All products');
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $resetUrl = $category !== null
        ? route('frontend.category', ['category' => $category->slug])
        : route('frontend.search');
    $hasFilters = $selectedSlugs !== []
        || request()->filled('min_price')
        || request()->filled('max_price')
        || $query !== '';
    $trail = [];
    $node = $category;

    while ($node !== null) {
        array_unshift($trail, $node);
        $node = $node->parent;
    }
@endphp

<x-layouts.frontend :title="$title">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-4 pb-8 sm:px-5 lg:px-10 lg:pt-6">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <h1 class="display text-[24px] leading-tight sm:text-[27px] lg:text-[30px]">
                @if ($query !== '' && $category === null)
                    <span class="text-ink-muted">{{ __('Results for') }}</span>
                    <span class="text-accent">“{{ $query }}”</span>
                @elseif ($category !== null)
                    {{ $category->name }}
                @else
                    {{ __('All products') }}
                @endif
            </h1>

            <nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center gap-1 text-[12px] text-ink-muted">
                <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
                <span aria-hidden="true">›</span>
                @forelse (array_slice($trail, 0, -1) as $crumb)
                    <a href="{{ route('frontend.category', ['category' => $crumb->slug]) }}" class="transition-colors hover:text-accent">{{ $crumb->name }}</a>
                    <span aria-hidden="true">›</span>
                @empty
                    @if ($trail === [])
                        <span class="text-ink">{{ $query !== '' ? __('Search') : __('Products') }}</span>
                    @endif
                @endforelse
                @if ($trail !== [])
                    <span class="text-ink">{{ $trail[array_key_last($trail)]->name }}</span>
                @endif
            </nav>
        </div>

        <form
            id="catalog-filters"
            method="GET"
            action="{{ $category !== null ? route('frontend.category', ['category' => $category->slug]) : route('frontend.search') }}"
            class="hidden"
        >
            @if ($query !== '')
                <input type="hidden" name="q" value="{{ $query }}">
            @endif

        </form>

        <div class="mt-4">
            <div class="flex flex-wrap items-center gap-2 rounded-md border border-line bg-white p-2.5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:gap-3 sm:p-3">
                <button
                    type="button"
                    data-filter-open
                    aria-controls="filter-panel"
                    aria-expanded="false"
                    class="order-1 inline-flex h-10 items-center gap-2 rounded-md border border-accent bg-white px-3 text-[12.5px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white md:hidden"
                >
                    <x-frontend.icon name="bars-staggered" :size="16" />
                    {{ __('Filters') }}
                </button>

                <p class="order-2 text-[11.5px] text-ink-muted md:order-1 md:mr-auto">
                    {{ trans_choice(':count product|:count products', $products->total(), ['count' => $products->total()]) }}
                </p>

                <div class="order-3 ml-auto flex shrink-0 items-center gap-2 md:order-2">
                    <label for="sort" class="hidden shrink-0 whitespace-nowrap text-[11.5px] font-medium text-ink-soft sm:block md:text-[12px]">{{ __('Sort by') }}</label>
                    <select
                        id="sort"
                        name="sort"
                        form="catalog-filters"
                        data-autosubmit
                        aria-label="{{ __('Sort by') }}"
                        class="h-10 w-[120px] rounded-md border border-line bg-white pl-2.5 pr-7 text-[12px] font-medium text-ink outline-none transition-colors focus:border-accent sm:w-[150px] sm:px-3 sm:text-[12.5px]"
                    >
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <button
                type="button"
                data-filter-close
                data-filter-scrim
                data-open="false"
                aria-label="{{ __('Close filters') }}"
                class="invisible fixed inset-0 z-40 bg-ink/40 opacity-0 transition-[opacity,visibility] duration-300 data-[open=true]:visible data-[open=true]:opacity-100 md:hidden"
            ></button>

            <div class="mt-4 grid items-start gap-5 md:grid-cols-[260px_minmax(0,1fr)] md:gap-6">
                <aside
                    id="filter-panel"
                    data-filter-panel
                    data-open="false"
                    class="fixed inset-y-0 left-0 z-50 w-[86%] max-w-[330px] -translate-x-full overflow-y-auto bg-paper p-4 transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] data-[open=true]:translate-x-0 md:static md:z-auto md:w-auto md:max-w-none md:translate-x-0 md:overflow-visible md:bg-transparent md:p-0 md:transition-none"
                >
                    <div class="mb-3 flex items-center justify-between md:hidden">
                        <h2 class="text-[15px] font-semibold text-ink">{{ __('Filters') }}</h2>
                        <button
                            type="button"
                            data-filter-close
                            aria-label="{{ __('Close filters') }}"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full text-ink-soft transition-colors hover:bg-paper-deep hover:text-ink"
                        >
                            <x-frontend.icon name="close" :size="17" />
                        </button>
                    </div>

                    <div class="flex flex-col gap-3">
                        @if ($filterCategories->isNotEmpty())
                            <section class="rounded-md border border-line bg-white p-4 shadow-[0_1px_3px_rgba(16,24,40,0.06)]" aria-labelledby="filter-category">
                                <h2 id="filter-category" class="relative w-fit pb-1.5 text-[11.5px] font-semibold uppercase tracking-[0.1em] text-ink">
                                    {{ __('Filter by category') }}
                                    <span class="absolute bottom-0 left-0 h-0.5 w-8 bg-accent"></span>
                                </h2>

                                <ul class="mt-3 flex flex-col gap-2.5">
                                    @foreach ($filterCategories as $node)
                                        <li>
                                            <label class="flex cursor-pointer items-center gap-2 text-[13px] text-ink-soft">
                                                <input
                                                    type="checkbox"
                                                    name="categories[]"
                                                    value="{{ $node->slug }}"
                                                    form="catalog-filters"
                                                    data-autosubmit
                                                    @checked(in_array($node->slug, $selectedSlugs, true))
                                                    class="h-4 w-4 rounded border-line accent-[var(--color-accent)]"
                                                >
                                                <span>{{ $node->name }}</span>
                                            </label>

                                            @if ($node->children->isNotEmpty())
                                                <ul class="mt-2 flex flex-col gap-2 pl-6">
                                                    @foreach ($node->children->filter(fn ($child): bool => $child->isActive()) as $child)
                                                        <li>
                                                            <label class="flex cursor-pointer items-center gap-2 text-[12.5px] text-ink-soft">
                                                                <input
                                                                    type="checkbox"
                                                                    name="categories[]"
                                                                    value="{{ $child->slug }}"
                                                                    form="catalog-filters"
                                                                    data-autosubmit
                                                                    @checked(in_array($child->slug, $selectedSlugs, true))
                                                                    class="h-4 w-4 rounded border-line accent-[var(--color-accent)]"
                                                                >
                                                                <span>{{ $child->name }}</span>
                                                            </label>

                                                            @if ($child->children->isNotEmpty())
                                                                <ul class="mt-2 flex flex-col gap-2 pl-6">
                                                                    @foreach ($child->children->filter(fn ($leaf): bool => $leaf->isActive()) as $leaf)
                                                                        <li>
                                                                            <label class="flex cursor-pointer items-center gap-2 text-[12px] text-ink-muted">
                                                                                <input
                                                                                    type="checkbox"
                                                                                    name="categories[]"
                                                                                    value="{{ $leaf->slug }}"
                                                                                    form="catalog-filters"
                                                                                    data-autosubmit
                                                                                    @checked(in_array($leaf->slug, $selectedSlugs, true))
                                                                                    class="h-4 w-4 rounded border-line accent-[var(--color-accent)]"
                                                                                >
                                                                                <span>{{ $leaf->name }}</span>
                                                                            </label>
                                                                        </li>
                                                                    @endforeach
                                                                </ul>
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif

                        <section class="rounded-md border border-line bg-white p-4 shadow-[0_1px_3px_rgba(16,24,40,0.06)]" aria-labelledby="filter-price">
                            <h2 id="filter-price" class="relative w-fit pb-1.5 text-[11.5px] font-semibold uppercase tracking-[0.1em] text-ink">
                                {{ __('Price range') }}
                                <span class="absolute bottom-0 left-0 h-0.5 w-8 bg-accent"></span>
                            </h2>

                            <div
                                class="relative mt-4 h-8"
                                data-price-range
                                data-low="{{ $boundMin }}"
                                data-high="{{ $boundMax }}"
                            >
                                <span class="absolute inset-x-0 top-1/2 h-1 -translate-y-1/2 rounded-full bg-line" aria-hidden="true"></span>
                                <span data-price-fill class="absolute top-1/2 h-1 -translate-y-1/2 rounded-full bg-accent" aria-hidden="true"></span>

                                <input
                                    type="range"
                                    name="min_price"
                                    data-price-min
                                    form="catalog-filters"
                                    min="{{ $boundMin }}"
                                    max="{{ $boundMax }}"
                                    step="1"
                                    value="{{ $minPrice }}"
                                    aria-label="{{ __('Minimum price') }}"
                                    class="range-input"
                                >
                                <input
                                    type="range"
                                    name="max_price"
                                    data-price-max
                                    form="catalog-filters"
                                    min="{{ $boundMin }}"
                                    max="{{ $boundMax }}"
                                    step="1"
                                    value="{{ $maxPrice }}"
                                    aria-label="{{ __('Maximum price') }}"
                                    class="range-input"
                                >
                            </div>

                            <div class="mt-2 flex items-center justify-between text-[12px] font-semibold text-ink [font-variant-numeric:tabular-nums]">
                                <span data-price-min-label>{{ $money($minPrice) }}</span>
                                <span data-price-max-label>{{ $money($maxPrice) }}</span>
                            </div>

                            <div class="mt-3 flex items-center gap-2">
                                <button
                                    type="submit"
                                    form="catalog-filters"
                                    class="inline-flex h-9 flex-1 items-center justify-center rounded-md border border-accent bg-accent px-3 text-[12px] font-semibold text-white transition-colors hover:bg-accent-hover"
                                >{{ __('Apply') }}</button>

                                @if ($hasFilters)
                                    <a
                                        href="{{ $resetUrl }}"
                                        class="inline-flex h-9 items-center justify-center rounded-md border border-line px-3 text-[12px] font-medium text-ink-soft transition-colors hover:border-accent hover:text-accent"
                                    >{{ __('Clear') }}</a>
                                @endif
                            </div>
                        </section>
                    </div>
                </aside>

                <div class="min-w-0">
                    @if ($products->isEmpty())
                        <div class="py-14">
                            <p class="display text-[20px] leading-tight sm:text-[22px]">
                                {{ $query === '' && $category === null ? __('The catalog is being prepared.') : __('Nothing here yet.') }}
                            </p>
                            <p class="mt-2 max-w-[42ch] text-[13.5px] leading-relaxed text-ink-muted">
                                {{ __('Try a wider price range, or clear the filters to see the whole selection.') }}
                            </p>
                            @if ($hasFilters)
                                <a
                                    href="{{ $resetUrl }}"
                                    class="mt-4 inline-flex h-10 items-center rounded-md border border-accent px-4 text-[13px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white"
                                >{{ __('Clear filters') }}</a>
                            @endif
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                            @foreach ($products as $product)
                                <x-frontend.product-card :product="$product" />
                            @endforeach
                        </div>

                        @if ($products->hasPages())
                            <nav aria-label="{{ __('Pagination') }}" class="mt-10 flex items-center justify-between border-t border-line pt-5">
                                @if ($products->onFirstPage())
                                    <span class="micro text-ink-muted/50">{{ __('Previous') }}</span>
                                @else
                                    <a href="{{ $products->previousPageUrl() }}" rel="prev" class="micro text-ink-soft transition-colors hover:text-accent">
                                        {{ __('Previous') }}
                                    </a>
                                @endif

                                <span class="micro text-ink-muted">
                                    {{ __('Page :page of :last', ['page' => $products->currentPage(), 'last' => $products->lastPage()]) }}
                                </span>

                                @if ($products->hasMorePages())
                                    <a href="{{ $products->nextPageUrl() }}" rel="next" class="micro text-ink-soft transition-colors hover:text-accent">
                                        {{ __('Next') }}
                                    </a>
                                @else
                                    <span class="micro text-ink-muted/50">{{ __('Next') }}</span>
                                @endif
                            </nav>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layouts.frontend>
