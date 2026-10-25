@props([
    'invalid' => false,
    'size' => 'md',
])

@php
    // As with the input: a phone gets the taller control so a thumb can land on it.
    $sizes = [
        'md' => 'h-11 px-3 text-[15px]',
        'sm' => 'h-11 px-2.5 text-[13px] sm:h-9',
    ];
@endphp

<select @if ($invalid) aria-invalid="true" @endif {{ $attributes->class([
    'block w-full rounded-admin border bg-surface text-ink',
    'transition-colors duration-150',
    'focus:border-accent focus:ring-[3px] focus:ring-accent/20 focus:outline-none',
    'disabled:cursor-not-allowed disabled:bg-canvas disabled:text-ink-muted',
    $sizes[$size] ?? $sizes['md'],
    $invalid ? 'border-danger focus:border-danger focus:ring-danger/20' : 'border-line-strong hover:border-ink-muted',
]) }}>{{ $slot }}</select>
