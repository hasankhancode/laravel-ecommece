@props(['name', 'size' => 20, 'stroke' => 1.5])

@php
    $paths = [
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'bag' => '<path d="M5.5 8h13l-1 11.2a1.6 1.6 0 0 1-1.6 1.5H8.1a1.6 1.6 0 0 1-1.6-1.5L5.5 8Z"/><path d="M9 8V6.6a3 3 0 0 1 6 0V8"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'phone' => '<path d="M7.2 4.5h2.3l1.2 3-1.7 1.3a10.5 10.5 0 0 0 5.2 5.2l1.3-1.7 3 1.2v2.3a2 2 0 0 1-2.2 2A15.6 15.6 0 0 1 5.2 6.7a2 2 0 0 1 2-2.2Z"/>',
        'whatsapp' => '<path d="M20 11.7A7.9 7.9 0 0 1 8.4 18.6L4.5 19.7l1.2-3.8A7.9 7.9 0 1 1 20 11.7Z"/><path d="M9.4 8.6c-.3.7-.1 1.7.4 2.5a6 6 0 0 0 2.6 2.2c.7.3 1.4.4 1.9.3l.8-1.1-1.7-.9-.7.7a4.3 4.3 0 0 1-1.9-1.9l.7-.7-.8-1.6-1.3.5Z"/>',
        'chevron' => '<path d="m7 10 5 5 5-5"/>',
        'truck' => '<path d="M3.5 6.5h9v9h-9zM12.5 9.5h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="16.5" cy="17.5" r="1.6"/>',
        'shield' => '<path d="M12 4.2 19 6v6c0 4-3 6.4-7 7.8-4-1.4-7-3.8-7-7.8V6l7-1.8Z"/><path d="m9.2 11.8 2 2 3.6-3.8"/>',
        'route' => '<circle cx="6" cy="6" r="2"/><circle cx="18" cy="18" r="2"/><path d="M8 6h6a3 3 0 0 1 0 6H9a3 3 0 0 0 0 6h7"/>',
        'document' => '<path d="M6.5 4.5h7l4 4v11h-11z"/><path d="M13.5 4.5v4h4M9 12.5h6M9 16h4"/>',
        'plus' => '<path d="M12 6v12M6 12h12"/>',
        'minus' => '<path d="M6 12h12"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'bars-staggered' => '<path d="M4 6.5h16M8.5 12h11.5M4 17.5h16"/>',
        'pause' => '<path d="M9 6v12M15 6v12"/>',
        'play' => '<path d="M8 5.5 18.5 12 8 18.5Z"/>',
        'user' => '<circle cx="12" cy="8.5" r="3.4"/><path d="M5.2 19.2c.6-3.1 3.4-5 6.8-5s6.2 1.9 6.8 5"/>',
        'heart' => '<path d="M12 19.5s-7-4.2-7-9a3.9 3.9 0 0 1 7-2.4A3.9 3.9 0 0 1 19 10.5c0 4.8-7 9-7 9Z"/>',
        'block' => '<circle cx="12" cy="12" r="8"/><path d="m6.4 6.4 11.2 11.2"/>',
        'pin' => '<path d="M12 21s-6.5-5.4-6.5-10a6.5 6.5 0 0 1 13 0c0 4.6-6.5 10-6.5 10Z"/><circle cx="12" cy="10.6" r="2.4"/>',
        'mail' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="m4.5 7 7.5 5.5L19.5 7"/>',
        'check' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'home' => '<path d="M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5h-5v5H5a1 1 0 0 1-1-1Z"/>',
        'facebook' => '<path d="M14.5 8.5H17V5h-2.5C11.9 5 10 6.9 10 9.5V12H7.5v3.5H10V21h3.5v-5.5H16l.5-3.5h-3V9.7c0-.7.4-1.2 1-1.2Z"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".8" fill="currentColor" stroke="none"/>',
        'youtube' => '<rect x="3" y="6.5" width="18" height="11" rx="3"/><path d="m10.5 10 4.5 2-4.5 2z" fill="currentColor" stroke="none"/>',
    ];
@endphp

<svg
    {{ $attributes->merge(['class' => 'shrink-0']) }}
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="{{ $stroke }}"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
    focusable="false"
>{!! $paths[$name] ?? '' !!}</svg>
