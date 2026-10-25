@php
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $stats = [
        ['label' => __('Total orders'), 'value' => $total, 'accent' => true],
        ['label' => __('Confirmed'), 'value' => $counts[\App\Models\Order::STATUS_CONFIRMED] ?? 0, 'accent' => false],
        ['label' => __('Cancelled'), 'value' => $counts[\App\Models\Order::STATUS_CANCELLED] ?? 0, 'accent' => false],
        ['label' => __('Delivered'), 'value' => $counts[\App\Models\Order::STATUS_DELIVERED] ?? 0, 'accent' => false],
        ['label' => __('Returned'), 'value' => $counts[\App\Models\Order::STATUS_RETURNED] ?? 0, 'accent' => false],
    ];
@endphp

<x-layouts.account :title="__('Dashboard')">
    <p class="-mt-1 text-[13px] text-ink-muted">
        {{ __('Hello :name, this is your order history at a glance.', ['name' => $customer->name]) }}
    </p>

    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($stats as $stat)
            <div @class([
                'rounded-md border bg-white p-3.5 shadow-[0_1px_3px_rgba(16,24,40,0.06)]',
                'border-accent/40' => $stat['accent'],
                'border-line' => ! $stat['accent'],
            ])>
                <p class="text-[10.5px] font-semibold uppercase tracking-[0.08em] text-ink-muted">{{ $stat['label'] }}</p>
                <p @class([
                    'mt-1.5 font-mono text-[22px] font-semibold leading-none [font-variant-numeric:tabular-nums]',
                    'text-accent' => $stat['accent'],
                    'text-ink' => ! $stat['accent'],
                ])>{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    <section class="mt-5 rounded-md border border-line bg-white shadow-[0_1px_3px_rgba(16,24,40,0.06)]" aria-labelledby="recent-orders">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3.5">
            <h2 id="recent-orders" class="text-[14px] font-semibold text-ink">{{ __('Recent orders') }}</h2>
            <a
                href="{{ route('frontend.account.orders.index') }}"
                class="text-[12px] font-semibold text-accent transition-colors hover:text-accent-hover"
            >{{ __('View all') }}</a>
        </div>

        @if ($recent->isEmpty())
            <div class="px-5 py-10 text-center">
                <p class="text-[14px] font-medium text-ink">{{ __('No orders yet') }}</p>
                <p class="mt-1 text-[12.5px] text-ink-muted">{{ __('Your orders will appear here after your first checkout.') }}</p>
                <a
                    href="{{ route('frontend.search') }}"
                    class="mt-4 inline-flex h-10 items-center rounded-md border border-accent px-4 text-[12.5px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white"
                >{{ __('Browse the catalog') }}</a>
            </div>
        @else
            <ul role="list" class="divide-y divide-line">
                @foreach ($recent as $order)
                    <li>
                        <a
                            href="{{ route('frontend.account.orders.show', $order) }}"
                            class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5 transition-colors hover:bg-paper/60"
                        >
                            <span class="font-mono text-[13px] font-semibold text-ink">
                                #{{ str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="text-[12px] text-ink-muted">{{ $order->created_at?->format('d M Y') }}</span>
                            <span class="text-[12px] text-ink-muted">
                                {{ trans_choice(':count item|:count items', $order->items_count) }}
                            </span>
                            <span class="rounded-full bg-accent-soft px-2.5 py-1 text-[10.5px] font-semibold uppercase tracking-[0.06em] text-accent">
                                {{ \Illuminate\Support\Str::headline($order->status) }}
                            </span>
                            <span class="ml-auto text-[13px] font-semibold text-ink">{{ $money((float) $order->total) }}</span>
                            <x-frontend.icon name="chevron" :size="14" class="-rotate-90 text-ink-muted" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.account>
