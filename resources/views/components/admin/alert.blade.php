@props([
    'variant' => 'danger',
])

@php
    $variants = [
        'danger' => 'border-danger/25 bg-danger-soft text-danger',
        'info' => 'border-accent/25 bg-accent-soft text-accent-hover',
        'success' => 'border-success/25 bg-surface text-success',
    ];
@endphp

<div role="alert" {{ $attributes->class([
    'rounded-admin border px-3.5 py-3 text-[13px] leading-relaxed',
    $variants[$variant] ?? $variants['danger'],
]) }}>
    {{ $slot }}
</div>
