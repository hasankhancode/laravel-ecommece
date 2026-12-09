@props([
    'paginator',
    'class' => 'mt-6 flex items-center justify-between border-t border-line pt-4',
])

@if ($paginator->hasPages())
    <nav aria-label="{{ __('Pagination') }}" {{ $attributes->merge(['class' => $class]) }}>
        @if ($paginator->onFirstPage())
            <span class="micro text-ink-muted/50">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="micro text-ink-soft transition-colors hover:text-accent">
                {{ __('Previous') }}
            </a>
        @endif

        <span class="micro text-ink-muted tabular-nums">
            {{ __('Page :page of :last', ['page' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="micro text-ink-soft transition-colors hover:text-accent">
                {{ __('Next') }}
            </a>
        @else
            <span class="micro text-ink-muted/50">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
