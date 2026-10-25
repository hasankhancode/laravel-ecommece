@props([
    'variant' => 'neutral',
])

@php
    $variants = [
        'neutral' => 'border-line bg-canvas text-ink-muted',
        'accent' => 'border-accent/25 bg-accent-soft text-accent-hover',
        'onRail' => 'border-white/15 bg-white/10 text-accent-ink',
    ];
@endphp

<span {{ $attributes->class([
    'label-micro inline-flex items-center gap-1.5 rounded-admin border px-2 py-1',
    $variants[$variant] ?? $variants['neutral'],
]) }}>
    {{ $slot }}
</span>
