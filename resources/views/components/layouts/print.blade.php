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
    <body class="print-body" data-auto-print>
        <div class="print-toolbar" role="toolbar" aria-label="{{ __('Print') }}">
            <a href="{{ route('admin.orders.index') }}" class="print-toolbar-action">{{ __('Back to orders') }}</a>

            <button type="button" data-print-button class="print-toolbar-button">
                {{ $button ?? __('Print') }}
            </button>
        </div>

        {{ $slot }}
    </body>
</html>
