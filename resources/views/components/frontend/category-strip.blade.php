@props(['categories', 'href' => null])

@if ($categories->isNotEmpty())
    <section class="store-cat-section" aria-labelledby="home-categories">
        <x-frontend.section-heading
            id="home-categories"
            :title="__('Featured Categories')"
            :href="$href"
            :link-label="__('View all products')"
        />

        <div class="swiper store-cat-rail" data-cat-swiper>
            <div class="swiper-wrapper">
                @foreach ($categories as $category)
                    @php
                        $icon = $category->iconUrl();
                    @endphp

                    <div class="swiper-slide">
                        <a
                            href="{{ route('frontend.category', ['category' => $category->slug]) }}"
                            class="store-cat-tile"
                        >
                            <span class="store-cat-icon" aria-hidden="true">
                                @if ($icon)
                                    <img src="{{ $icon }}" alt="" width="96" height="96" loading="lazy" decoding="async">
                                @else
                                    <span class="store-cat-letter">{{ mb_substr($category->name, 0, 1) }}</span>
                                @endif
                            </span>
                            <span class="store-cat-name">{{ $category->name }}</span>
                        </a>
                    </div>
                @endforeach
            </div>

            <button
                type="button"
                class="store-cat-arrow store-cat-arrow-prev"
                data-cat-prev
                aria-label="{{ __('Scroll categories left') }}"
            >
                <x-frontend.icon name="chevron" :size="18" />
            </button>

            <button
                type="button"
                class="store-cat-arrow store-cat-arrow-next"
                data-cat-next
                aria-label="{{ __('Scroll categories right') }}"
            >
                <x-frontend.icon name="chevron" :size="18" />
            </button>
        </div>
    </section>
@endif
