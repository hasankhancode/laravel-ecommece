@props(['sliders', 'shopName'])

@php
    $count = $sliders->count();
@endphp

<section
    class="store-hero-block"
    aria-roledescription="carousel"
    aria-label="{{ __('Featured') }}"
    data-slider
>
    <h1 class="sr-only">{{ $shopName }}</h1>

    <div class="store-hero-frame">
        <div class="store-hero">
            <div
                data-slider-track
                tabindex="0"
                aria-label="{{ __('Slides') }}"
                class="store-hero-track"
            >
                @foreach ($sliders as $index => $slide)
                    <div
                        class="store-hero-slide"
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ __(':index of :total', ['index' => $index + 1, 'total' => $count]) }}"
                        data-slide
                    >
                        @if (filled($slide->link))
                            <a href="{{ $slide->link }}" class="block">
                        @endif

                        <picture class="block">
                            <source media="(max-width: 767px)" srcset="{{ $slide->mobileUrl() }}">

                            <img
                                src="{{ $slide->imageUrl() }}"
                                srcset="{{ $slide->thumbUrl() }} 480w, {{ $slide->imageUrl() }} {{ \App\Models\Slider::BANNER_WIDTH }}w"
                                sizes="(max-width: 767px) 100vw, 1440px"
                                alt="{{ __(':shop offer', ['shop' => $shopName]) }}"
                                width="{{ \App\Models\Slider::BANNER_WIDTH }}"
                                height="{{ \App\Models\Slider::BANNER_HEIGHT }}"
                                class="store-hero-image"
                                @if ($index === 0) fetchpriority="high" @else loading="lazy" @endif
                                decoding="async"
                            >
                        </picture>

                        @if (filled($slide->link))
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($count > 1)
                <button
                    type="button"
                    data-slider-prev
                    aria-label="{{ __('Previous slide') }}"
                    class="store-hero-arrow store-hero-prev rounded-full!"
                >
                    <x-frontend.icon name="chevron" :size="20" class="rotate-90" />
                </button>

                <button
                    type="button"
                    data-slider-next
                    aria-label="{{ __('Next slide') }}"
                    class="store-hero-arrow store-hero-next rounded-full!"
                >
                    <x-frontend.icon name="chevron" :size="20" class="-rotate-90" />
                </button>
            @endif
        </div>

        @if ($count > 1)
            <div class="store-hero-dots rounded-full!">
                @foreach ($sliders as $index => $slide)
                    <button
                        type="button"
                        data-slider-dot="{{ $index }}"
                        aria-label="{{ __('Go to slide :index', ['index' => $index + 1]) }}"
                        aria-current="{{ $index === 0 ? 'true' : 'false' }}"
                        class="store-hero-dot rounded-full!"
                    ></button>
                @endforeach
            </div>

            <p class="sr-only" aria-live="polite" data-slider-status></p>
        @endif
    </div>
</section>
