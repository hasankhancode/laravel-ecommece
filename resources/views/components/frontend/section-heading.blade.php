@props(['id', 'title', 'subtitle' => null, 'href' => null, 'linkLabel' => null])

<div {{ $attributes->merge(['class' => 'store-section-head']) }}>
    <div class="min-w-0">
        <h2 id="{{ $id }}" class="store-section-title">{{ $title }}</h2>
        @if (filled($subtitle))
            <p class="store-section-sub">{{ $subtitle }}</p>
        @endif
    </div>

    @if (filled($href))
        <a href="{{ $href }}" class="store-link">
            {{ $linkLabel ?? __('View all') }}
            <x-frontend.icon name="arrow" :size="15" />
        </a>
    @endif
</div>
