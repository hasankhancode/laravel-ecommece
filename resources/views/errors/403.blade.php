<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        {{-- Refusal is exactly the moment the database might be the problem, so this page
             reads the shop's name and icon if it can, and the application's name if it
             cannot. --}}
        @php($shop = rescue(fn () => \App\Models\Setting::current(), null))

        <title>{{ __('Not allowed') }} &middot; {{ $shop?->shopName() ?? config('app.name', 'Laravel') }}</title>

        @if (($favicon = $shop?->faviconUrl()) !== null)
            <link rel="icon" href="{{ $favicon }}" />
        @endif

        @fonts

        @vite(['resources/css/admin.css'])
    </head>
    <body class="h-full">
        <div class="flex min-h-dvh items-center justify-center px-5 py-12">
            <div class="w-full max-w-[26rem] rounded-admin border border-line bg-surface p-8 shadow-card">
                <p class="font-mono text-[12px] tabular-nums text-ink-muted">403</p>

                <h1 class="mt-1 text-[20px] leading-tight font-semibold tracking-[-0.01em] text-ink">
                    {{ __('You do not have access to this page') }}
                </h1>

                <p class="mt-2 text-[13px] leading-relaxed text-ink-muted">
                    {{ __('Your roles do not include the permission this page needs. Ask a super admin to grant it.') }}
                </p>

                <div class="mt-6">
                    <x-admin.button :href="route('admin.dashboard')" size="sm">{{ __('Back to the console') }}</x-admin.button>
                </div>
            </div>
        </div>
    </body>
</html>
