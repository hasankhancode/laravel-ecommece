@props([
    'title' => 'Print',
    'page' => 'A4',
    'margin' => '10mm',
    'button' => null,
])

{{--
 | The print sheet. No sidebar, no navbar, no console chrome: the sheet is the page.
 | It still loads admin.css, so the tokens and Instrument Sans apply, and it carries the
 | browser's print dialog trigger.
 |
 | `page` and `margin` are the sheet the document wants. CSS keeps `@page` global to the
 | document, so each print view states its own rather than sharing one.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ $title }}</title>

        @fonts

        @vite(['resources/css/admin.css', 'resources/js/admin.js'])

        <style>
            @page {
                size: {{ $page }};
                margin: {{ $margin }};
            }
        </style>
    </head>
    <body class="bg-surface text-ink print:bg-white" data-auto-print>
        <div class="fixed top-0 right-0 z-20 flex items-center gap-2 px-4 py-3 print:hidden" role="toolbar" aria-label="{{ __('Print') }}">
            <a
                href="{{ route('admin.orders.index') }}"
                class="inline-flex h-9 items-center rounded-admin border border-line-strong bg-surface px-3.5 font-sans text-[13px] font-semibold text-ink no-underline hover:border-ink-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >{{ __('Back to orders') }}</a>

            <button
                type="button"
                data-print-button
                class="inline-flex h-9 cursor-pointer items-center rounded-admin border border-accent bg-accent px-3.5 font-sans text-[13px] font-semibold text-surface hover:border-ink-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                {{ $button ?? __('Print') }}
            </button>
        </div>

        {{ $slot }}
    </body>
</html>
