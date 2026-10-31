@props(['title' => null, 'description' => null])

@php
    $settings = \App\Models\Setting::current();
    $shopName = $settings->shopName();
    $cart = app(\App\Frontend\Cart::class);
    $primary = $settings->primary_color ?: '#0e6b63';
    $secondary = $settings->secondary_color ?: '#3d4644';
    $pageTitle = $title === null ? $shopName : $title.' | '.$shopName;
    $metaDescription = $description ?: $settings->meta_description ?: $settings->site_description;
    $seo = $seo ?? app(\App\Seo\SeoManager::class)->fallback($title, $metaDescription);

    if (! request()->routeIs('home', 'frontend.search', 'frontend.category', 'frontend.product', 'frontend.page')) {
        $seo['robots'] = 'noindex,nofollow';
    } elseif (($seo['robots'] ?? 'index,follow') === 'index,follow') {
        $seo['robots'] = 'index,follow,max-image-preview:large,max-snippet:-1';
    }

    $absoluteUrl = fn (?string $value): ?string => filled($value) && ! str_starts_with($value, 'http')
        ? url($value)
        : $value;
    $seoImage = $absoluteUrl($seo['image'] ?? $settings->logoUrl());
    $navCategories = \App\Frontend\StoreCache::remember(
        'nav.categories',
        now()->addMinutes(15),
        fn () => \App\Models\Category::query()
            ->with('children.children')
            ->whereNull('parent_id')
            ->where('status', \App\Models\Category::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(),
    );
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $seo['title'] ?? $pageTitle }}</title>
    @if (filled($seo['description'] ?? $metaDescription))
        <meta name="description" content="{{ $seo['description'] ?? $metaDescription }}">
    @endif
    @if (filled($settings->meta_keywords))
        <meta name="keywords" content="{{ $settings->meta_keywords }}">
    @endif
    @if (filled($settings->meta_author))
        <meta name="author" content="{{ $settings->meta_author }}">
    @endif
    <meta name="robots" content="{{ $seo['robots'] ?? 'index,follow' }}">
    <link rel="canonical" href="{{ $seo['canonical'] ?? url()->current() }}">
    <meta name="theme-color" content="{{ $primary }}">

    <meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
    <meta property="og:site_name" content="{{ $shopName }}">
    <meta property="og:title" content="{{ $seo['title'] ?? $pageTitle }}">
    <meta property="og:description" content="{{ $seo['description'] ?? $metaDescription }}">
    <meta property="og:url" content="{{ $seo['canonical'] ?? url()->current() }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    @if (filled($seoImage))
        <meta property="og:image" content="{{ $seoImage }}">
        <meta property="og:image:alt" content="{{ $seo['title'] ?? $pageTitle }}">
    @endif

    <meta name="twitter:card" content="{{ filled($seoImage) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seo['title'] ?? $pageTitle }}">
    <meta name="twitter:description" content="{{ $seo['description'] ?? $metaDescription }}">
    @if (filled($seoImage))
        <meta name="twitter:image" content="{{ $seoImage }}">
        <meta name="twitter:image:alt" content="{{ $seo['title'] ?? $pageTitle }}">
    @endif

    @foreach (($seo['schemas'] ?? []) as $schema)
        <script type="application/ld+json">@json($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
    @endforeach

    @if ($settings->faviconUrl())
        <link rel="icon" href="{{ $settings->faviconUrl() }}">
    @endif

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@300;400;500;600;700&family=Jost:wght@300;400;500;600;700&family=Tiro+Bangla:ital@0;1&display=swap"
    >

    <style>
        :root {
            --store-accent: {{ $primary }};
            --store-secondary: {{ $secondary }};
            --store-accent-hover: color-mix(in oklab, {{ $primary }} 82%, #000);
            --store-accent-soft: color-mix(in oklab, {{ $primary }} 12%, #fff);
            --store-accent-ink: color-mix(in oklab, {{ $primary }} 42%, #121410);
            --store-ink: color-mix(in oklab, {{ $secondary }} 38%, #121410);
            --store-muted: color-mix(in oklab, {{ $secondary }} 26%, #6a655a);
            --store-line: color-mix(in oklab, {{ $secondary }} 10%, #e2dbcd);
            --store-cream: color-mix(in oklab, {{ $primary }} 6%, #faf9f6);
            --store-card: color-mix(in oklab, {{ $primary }} 2%, #ffffff);
        }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($settings->recaptcha_enabled && filled($settings->recaptcha_site_key) && request()->routeIs('frontend.checkout'))
        <script src="https://www.google.com/recaptcha/api.js?render={{ $settings->recaptcha_site_key }}" async defer></script>
    @endif
    <x-frontend.tracking />
</head>
<body @class([
    'min-h-dvh bg-white text-ink antialiased',
    'pb-[calc(56px+env(safe-area-inset-bottom))] md:pb-0' => ! request()->routeIs('frontend.checkout', 'frontend.order.received'),
])>
    <a
        href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-full focus:bg-ink focus:px-4 focus:py-2 focus:text-[13px] focus:text-paper"
    >{{ __('Skip to content') }}</a>

    <x-frontend.header :settings="$settings" :count="$cart->count()" :categories="$navCategories" />

    @if (session('status') || session('error'))
        <div class="mx-auto w-full max-w-[1440px] px-5 pt-5 lg:px-10">
            <p
                role="status"
                class="border-b py-3 text-[13.5px] {{ session('error') ? 'border-amber-600/40 text-amber-800' : 'border-line text-ink-soft' }}"
            >{{ session('error') ?? session('status') }}</p>
        </div>
    @endif

    <main id="main">
        {{ $slot }}
    </main>

    <x-frontend.footer :settings="$settings" :categories="$navCategories" />

    @unless (request()->routeIs('frontend.checkout', 'frontend.order.received'))
        <x-frontend.mobile-nav :count="$cart->count()" />
    @endunless

    <x-frontend.cart-drawer
        :lines="$cart->lines()"
        :subtotal="$cart->subtotal()"
        :count="$cart->count()"
        :suggestions="$cart->suggestions()"
    />

    <x-frontend.nav-drawer :settings="$settings" :categories="$navCategories" />
</body>
</html>
