@props(['title' => 'Sign in'])

@php
    // The sign-in page wears the shop's name and icon like every other page does.
    $shop = \App\Models\Setting::current();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $title }} &middot; {{ $shop->shopName() }}</title>

        @if (($favicon = $shop->faviconUrl()) !== null)
            <link rel="icon" href="{{ $favicon }}" />
        @endif

        @fonts

        @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    </head>
    <body class="h-full">
        <div class="flex min-h-dvh flex-col">
            <main class="flex flex-1 items-center justify-center px-5 py-12">
                <div class="w-full max-w-[24rem] space-y-4">
                    {{-- A redirect after a write says what happened, on the page it lands on. --}}
                    @if (session('status'))
                        <x-admin.alert variant="success">{{ session('status') }}</x-admin.alert>
                    @endif

                    @if (session('error'))
                        <x-admin.alert variant="danger">{{ session('error') }}</x-admin.alert>
                    @endif

                    {{ $slot }}
                </div>
            </main>

            <footer class="flex h-14 shrink-0 items-center justify-between gap-4 border-t border-line px-5 lg:px-14">
                <span class="label-micro text-ink-muted">Authorized personnel only</span>

                <x-admin.clock />
            </footer>
        </div>
    </body>
</html>
