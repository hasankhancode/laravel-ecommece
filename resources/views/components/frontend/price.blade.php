@props(['amount', 'compare' => null, 'class' => ''])

@php
    $value = (float) $amount;
    $formatted = '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $was = $compare === null ? null : (float) $compare;
@endphp

<span {{ $attributes->merge(['class' => 'money inline-flex items-baseline gap-2 '.$class]) }}>
    <span>{{ $formatted }}</span>
    @if ($was !== null && $was > $value)
        <s class="text-[13px] text-ink-muted">৳{{ number_format($was, fmod($was, 1.0) === 0.0 ? 0 : 2) }}</s>
    @endif
</span>
