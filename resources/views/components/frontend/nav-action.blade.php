@props([
    'icon' => 'bag',
    'label' => '',
    'href' => null,
    'inert' => false,
    'badge' => null,
    'labelClass' => '',
])

@php
    $base = 'group inline-flex items-center gap-2 whitespace-nowrap rounded-md px-2 py-1.5 text-[12.5px] font-medium leading-none tracking-[0.01em] transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent';
    $tone = $inert
        ? 'text-ink-muted'
        : 'text-ink-soft hover:bg-accent-soft hover:text-ink';
    $count = 'absolute -right-2 -top-1.5 inline-flex h-4 min-w-4 items-center justify-center border border-surface bg-accent px-1 text-[10px] font-bold leading-none text-white [font-variant-numeric:tabular-nums] data-[empty=true]:border-paper-deep data-[empty=true]:bg-paper-deep data-[empty=true]:text-ink-muted';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $base.' '.$tone]) }}>
        <span class="relative">
            <x-frontend.icon :name="$icon" :size="20" />
            @if ($badge !== null)
                <span data-cart-count data-empty="{{ (int) $badge === 0 ? 'true' : 'false' }}" class="{{ $count }}">{{ $badge }}</span>
            @endif
        </span>
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </a>
@elseif ($inert)
    <span {{ $attributes->merge(['class' => $base.' '.$tone]) }} aria-disabled="true">
        <x-frontend.icon :name="$icon" :size="20" />
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </span>
@else
    <button type="button" {{ $attributes->merge(['class' => $base.' '.$tone]) }}>
        <span class="relative">
            <x-frontend.icon :name="$icon" :size="20" />
            @if ($badge !== null)
                <span data-cart-count data-empty="{{ (int) $badge === 0 ? 'true' : 'false' }}" class="{{ $count }}">{{ $badge }}</span>
            @endif
        </span>
        <span class="{{ $labelClass }}">{{ $label }}</span>
    </button>
@endif
