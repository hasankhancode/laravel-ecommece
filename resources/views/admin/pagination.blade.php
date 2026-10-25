@php
    $base = 'inline-flex h-8 min-w-8 items-center justify-center rounded-admin border px-2 text-[13px] tabular-nums transition-colors focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';
    $link = $base.' border-line text-ink-soft hover:border-ink-muted';
    $active = $base.' border-accent bg-accent font-semibold text-white';
    $inert = $base.' border-line text-ink-muted/70';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination navigation') }}" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-[13px] text-ink-muted">
            {{ __('Showing :from to :to of :total', [
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ]) }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="{{ $inert }}">{{ __('Previous') }}</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $link }}">{{ __('Previous') }}</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $inert }}">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $active }}">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="{{ $link }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $link }}">{{ __('Next') }}</a>
                @else
                    <span class="{{ $inert }}">{{ __('Next') }}</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
