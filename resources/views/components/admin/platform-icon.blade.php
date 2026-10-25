@props(['platform'])

@php
    // Four platforms, one accent hue. A brand-coloured logo would be the console's second
    // colour, which it does not have, so the mark here is the console's own: a hairline
    // tile carrying the platform's letters, in the register the wordmark's monogram uses.
    $initials = [
        \App\Models\TrackingIntegration::PLATFORM_FACEBOOK => 'FB',
        \App\Models\TrackingIntegration::PLATFORM_TIKTOK => 'TT',
        \App\Models\TrackingIntegration::PLATFORM_GOOGLE_ANALYTICS => 'GA',
        \App\Models\TrackingIntegration::PLATFORM_GOOGLE_TAG_MANAGER => 'GTM',
    ];
@endphp

<span
    {{ $attributes->class(['inline-flex h-8 min-w-8 shrink-0 items-center justify-center rounded-admin border border-line bg-canvas px-1.5 font-mono text-[11px] font-semibold tracking-[0.06em] text-ink-soft']) }}
    aria-hidden="true"
>{{ $initials[$platform] ?? '—' }}</span>
