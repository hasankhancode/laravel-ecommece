@php
    $shopName = $settings->shopName();
@endphp

<x-layouts.frontend>
    <div class="pb-2">
        @if ($sliders->isNotEmpty())
            <x-frontend.slider :sliders="$sliders" :shop-name="$shopName" />
        @else
            <section class="store-hero-block">
                <div class="store-hero store-hero-fallback">
                    <div class="store-hero-fallback-body">
                        <p class="micro text-ink-muted">{{ __('Welcome to') }}</p>
                        <h1 class="store-hero-title">{{ $shopName }}</h1>

                        @if (filled($settings->site_description))
                            <p class="store-hero-text">{{ $settings->site_description }}</p>
                        @endif

                        <a href="{{ route('frontend.search') }}" class="store-button store-button-dark">
                            {{ __('Browse the catalog') }}
                            <x-frontend.icon name="arrow" :size="16" />
                        </a>
                    </div>
                </div>
            </section>
        @endif

        <div
            class="mx-auto flex w-full max-w-[1440px] flex-col gap-8 px-3 pt-8 sm:px-5 md:gap-9 md:pt-10 lg:px-10"
            data-home-feed
            data-sections-url="{{ route('frontend.sections') }}"
            data-next-page="{{ $sections->hasMorePages() ? $sections->currentPage() + 1 : '' }}"
            data-has-more="{{ $sections->hasMorePages() ? 'true' : 'false' }}"
        >
            <x-frontend.category-strip :categories="$categories" :href="route('frontend.search')" />

            @if ($products->isNotEmpty())
                <section class="flex flex-col gap-3.5" aria-labelledby="home-top-picks">
                    <x-frontend.section-heading
                        id="home-top-picks"
                        :title="__('Top Selling Products')"
                        :href="route('frontend.search')"
                        :link-label="__('View all products')"
                    />

                    <div class="store-top-picks" data-top-picks>
                        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-5 store-top-picks-rail" data-top-picks-rail>
                            @foreach ($products as $product)
                                <x-frontend.product-card :product="$product" />
                            @endforeach
                        </div>

                        <div class="store-top-picks-nav">
                            <button type="button" class="store-top-picks-arrow" data-top-picks-prev aria-label="{{ __('Scroll top selling products left') }}">
                                <x-frontend.icon name="chevron" :size="18" class="rotate-90" />
                            </button>
                            <button type="button" class="store-top-picks-arrow" data-top-picks-next aria-label="{{ __('Scroll top selling products right') }}">
                                <x-frontend.icon name="chevron" :size="18" class="-rotate-90" />
                            </button>
                        </div>
                    </div>
                </section>
            @else
                <section class="border-t border-line py-14" aria-labelledby="home-empty">
                    <h2 id="home-empty" class="font-display text-[26px] font-semibold leading-[1.2] text-ink">{{ __('The catalog is being prepared.') }}</h2>
                    <p class="mt-2.5 max-w-[42ch] text-[14px] leading-[1.6] text-ink-muted">
                        {{ __('The shop adds its pieces here as they are published. Please look again soon.') }}
                    </p>
                </section>
            @endif

            <div class="contents" data-sections-list>
                @foreach ($sections as $section)
                    @include('frontend._category-section', ['section' => $section])
                @endforeach
            </div>

            <div class="h-px w-full" data-sections-sentinel aria-hidden="true"></div>
        </div>
    </div>
</x-layouts.frontend>
