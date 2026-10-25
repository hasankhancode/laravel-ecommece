@props(['title' => 'Console'])

@php
    // One read of the shop's settings serves both the tab's name and its icon.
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
        {{--
         | The shell is out of flow on purpose. A static `h-dvh` box with a nested
         | scroller still lets the inner column's overflow stretch the document, which
         | makes the whole page scroll and exposes empty space under the sheet.
         --}}
        <div class="fixed inset-0 flex overflow-hidden">
            <x-admin.sidebar />

            {{--
             | The navbar sits outside the scrolling column rather than sticking to it: a
             | sticky header is a composited layer that repaints on every scroll frame and
             | can be left behind by the compositor. Out here it is an ordinary flex item,
             | and it never overlaps what scrolls under it.
             --}}
            <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <x-admin.navbar :title="$title" />

                {{--
                 | The save bar is pinned to the bottom of the scroller, so a field scrolled
                 | to by anchor or by focus stops above it instead of under it.
                 --}}
                <main class="min-h-0 flex-1 scroll-pb-24 overflow-y-auto px-5 pt-8 pb-8 [&:has([data-save-bar])]:pb-0 lg:px-8">
                    @if (session('status') !== null || session('error') !== null)
                        <div class="mb-6 space-y-3">
                            @if (session('status') !== null)
                                <x-admin.alert variant="success">{{ session('status') }}</x-admin.alert>
                            @endif

                            @if (session('error') !== null)
                                <x-admin.alert variant="danger">{{ session('error') }}</x-admin.alert>
                            @endif
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
