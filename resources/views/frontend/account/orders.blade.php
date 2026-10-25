@php
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $tabBase = 'inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3 py-1.5 text-[12px] font-medium transition-colors';
@endphp

<x-layouts.account :title="__('Orders')">
    <nav aria-label="{{ __('Order status') }}" class="-mt-1 flex gap-2 overflow-x-auto pb-1">
        <a
            href="{{ route('frontend.account.orders.index') }}"
            @class([
                $tabBase,
                'border-accent bg-accent text-white' => $status === null,
                'border-line bg-white text-ink-soft hover:border-accent hover:text-accent' => $status !== null,
            ])
        >
            {{ __('All') }}
            <span class="text-[11px] opacity-70">{{ $total }}</span>
        </a>

        @foreach (\App\Models\Order::statuses() as $option)
            <a
                href="{{ route('frontend.account.orders.index', ['status' => $option]) }}"
                @class([
                    $tabBase,
                    'border-accent bg-accent text-white' => $status === $option,
                    'border-line bg-white text-ink-soft hover:border-accent hover:text-accent' => $status !== $option,
                ])
            >
                {{ \Illuminate\Support\Str::headline($option) }}
                <span class="text-[11px] opacity-70">{{ $counts[$option] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-4 rounded-md border border-line bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]">
        @if ($orders->isEmpty())
            <div class="px-5 py-12 text-center">
                <p class="text-[14px] font-medium text-ink">{{ __('No orders in this view') }}</p>
                <p class="mt-1 text-[12.5px] text-ink-muted">{{ __('Try another status, or place your first order.') }}</p>
                <a
                    href="{{ route('frontend.search') }}"
                    class="mt-4 inline-flex h-10 items-center rounded-md border border-accent px-4 text-[12.5px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white"
                >{{ __('Browse the catalog') }}</a>
            </div>
        @else
            <ul role="list" class="divide-y divide-line">
                @foreach ($orders as $order)
                    <li>
                        <a
                            href="{{ route('frontend.account.orders.show', $order) }}"
                            class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 transition-colors hover:bg-paper/60 sm:px-5"
                        >
                            <span class="w-full font-mono text-[13.5px] font-semibold text-ink sm:w-auto">
                                #{{ str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT) }}
                            </span>

                            <span class="text-[12px] text-ink-muted">{{ $order->created_at?->format('d M Y, h:i A') }}</span>

                            <span class="text-[12px] text-ink-muted">
                                {{ trans_choice(':count item|:count items', $order->items_count) }}
                            </span>

                            <span class="rounded-full bg-accent-soft px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-[0.06em] text-accent">
                                {{ \Illuminate\Support\Str::headline($order->status) }}
                            </span>

                            <span class="ml-auto text-[13.5px] font-semibold text-ink">{{ $money((float) $order->total) }}</span>
                            <x-frontend.icon name="chevron" :size="14" class="-rotate-90 text-ink-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if ($orders->hasPages())
        <nav aria-label="{{ __('Pagination') }}" class="mt-6 flex items-center justify-between border-t border-line pt-4">
            @if ($orders->onFirstPage())
                <span class="micro text-ink-muted/50">{{ __('Previous') }}</span>
            @else
                <a href="{{ $orders->previousPageUrl() }}" rel="prev" class="micro text-ink-soft transition-colors hover:text-accent">{{ __('Previous') }}</a>
            @endif

            <span class="micro text-ink-muted">{{ __('Page :page of :last', ['page' => $orders->currentPage(), 'last' => $orders->lastPage()]) }}</span>

            @if ($orders->hasMorePages())
                <a href="{{ $orders->nextPageUrl() }}" rel="next" class="micro text-ink-soft transition-colors hover:text-accent">{{ __('Next') }}</a>
            @else
                <span class="micro text-ink-muted/50">{{ __('Next') }}</span>
            @endif
        </nav>
    @endif
</x-layouts.account>
