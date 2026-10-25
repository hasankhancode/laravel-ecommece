@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variants = [
        'primary' => 'bg-accent text-white hover:bg-accent-hover',
        'secondary' => 'border border-line-strong bg-surface text-ink hover:border-ink-muted',
        'quiet' => 'text-ink-soft hover:bg-accent-soft hover:text-accent-hover',
        'danger' => 'bg-danger text-white hover:bg-danger/90',
        'quiet-danger' => 'text-danger hover:bg-danger-soft',
    ];

    $sizes = [
        'md' => 'h-11 gap-2 px-5 text-sm',
        'sm' => 'h-8 gap-1.5 px-3 text-[13px]',
    ];

    $classes = [
        'inline-flex items-center justify-center rounded-admin font-semibold',
        'transition-colors duration-150',
        'focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none',
        'disabled:pointer-events-none disabled:opacity-50',
        $sizes[$size] ?? $sizes['md'],
        $variants[$variant] ?? $variants['primary'],
    ];
@endphp

@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
