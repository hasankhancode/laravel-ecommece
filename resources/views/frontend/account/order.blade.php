@php
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $invoice = str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT);
    $history = $order->statusHistories;
@endphp

<x-layouts.account :title="__('Order #:invoice', ['invoice' => $invoice])">
    <a
        href="{{ route('frontend.account.orders.index') }}"
        class="-mt-1 inline-flex items-center gap-1.5 text-[12.5px] font-medium text-ink-soft transition-colors hover:text-accent"
    >
        <x-frontend.icon name="arrow" :size="14" class="rotate-180" />
        {{ __('Back to orders') }}
    </a>

    <div class="mt-3 rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
            <div>
                <p class="text-[11px] uppercase tracking-[0.08em] text-ink-muted">{{ __('Invoice') }}</p>
                <p class="mt-1 font-mono text-[18px] font-semibold text-ink">#{{ $invoice }}</p>
                <p class="mt-0.5 text-[12px] text-ink-muted">
                    {{ __('Placed :date', ['date' => $order->created_at?->format('d M Y, h:i A')]) }}
                </p>
            </div>

            <span class="rounded-full bg-accent-soft px-3 py-1.5 text-[11.5px] font-semibold uppercase tracking-[0.06em] text-accent">
                {{ \Illuminate\Support\Str::headline($order->status) }}
            </span>
        </div>

        <div class="mt-4 grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)]">
            <div>
                <section aria-labelledby="account-order-items">
                    <h2 id="account-order-items" class="text-[13px] font-semibold text-ink">{{ __('Items') }}</h2>

                    <ul class="mt-2 flex flex-col gap-2 text-[13px]">
                        @foreach ($order->items as $item)
                            <li class="flex items-start justify-between gap-3">
                                <span class="min-w-0 text-ink-soft">
                                    {{ $item->name }}
                                    @if (filled($item->variant_name))
                                        <span class="block text-[11.5px] text-ink-muted">{{ $item->variant_name }}</span>
                                    @endif
                                    <span class="text-ink-muted">× {{ $item->quantity }}</span>
                                </span>
                                <span class="shrink-0 font-medium text-ink">{{ $money((float) $item->total) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="mt-4 flex flex-col gap-2 border-t border-line pt-3 text-[13px]">
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ __('Subtotal') }}</span>
                            <span class="font-medium text-ink">{{ $money((float) $order->subtotal) }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ __('Delivery') }}</span>
                            <span class="font-medium text-ink">{{ $money((float) $order->delivery_charge) }}</span>
                        </div>
                        @if ($discount > 0)
                            <div class="flex justify-between gap-3 text-[#1b7f4b]">
                                <span>{{ __('Discount') }}</span>
                                <span class="font-medium">−{{ $money($discount) }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between gap-3 border-t border-line pt-2">
                            <span class="text-[14px] font-semibold text-ink">{{ __('Total') }}</span>
                            <span class="text-[17px] font-bold text-accent">{{ $money((float) $order->total) }}</span>
                        </div>
                        <div class="flex justify-between gap-3 text-[12px] text-ink-muted">
                            <span>{{ __('Payment') }}</span>
                            <span>{{ $order->payment_method === 'cod' ? __('Cash on delivery') : \Illuminate\Support\Str::headline((string) $order->payment_method) }}</span>
                        </div>
                    </div>
                </section>

                <section class="mt-5 border-t border-line pt-4" aria-labelledby="account-order-address">
                    <h2 id="account-order-address" class="text-[13px] font-semibold text-ink">{{ __('Delivery address') }}</h2>
                    <p class="mt-1.5 max-w-[46ch] whitespace-pre-line text-[13px] leading-relaxed text-ink-soft">{{ $order->address }}</p>
                    @if (filled($order->note))
                        <p class="mt-2 text-[12.5px] text-ink-muted">{{ __('Note: :note', ['note' => $order->note]) }}</p>
                    @endif
                </section>

                @if ($order->shipment !== null)
                    <section class="mt-5 border-t border-line pt-4" aria-labelledby="account-order-courier">
                        <h2 id="account-order-courier" class="text-[13px] font-semibold text-ink">{{ __('Courier') }}</h2>
                        <div class="mt-1.5 flex flex-wrap items-baseline justify-between gap-2">
                            <p class="text-[13.5px] font-semibold text-ink">{{ $order->shipment->courier?->name ?? __('Courier') }}</p>
                            <p class="text-[12px] text-ink-muted">{{ \Illuminate\Support\Str::headline((string) $order->shipment->state) }}</p>
                        </div>
                        @if (filled($order->shipment->tracking_id))
                            <p class="mt-1 text-[12.5px] text-ink-soft">
                                {{ __('Tracking number') }}:
                                <span class="font-mono font-semibold text-ink">{{ $order->shipment->tracking_id }}</span>
                            </p>
                        @endif
                    </section>
                @endif
            </div>

            <section class="rounded-md border border-line bg-paper p-4" aria-labelledby="account-order-history">
                <h2 id="account-order-history" class="text-[12px] font-semibold uppercase tracking-[0.08em] text-ink-muted">{{ __('Status history') }}</h2>

                <ol class="mt-3 flex flex-col">
                    @forelse ($history as $entry)
                        <li class="relative flex gap-3 pb-4 pl-1 last:pb-0">
                            <span class="relative z-[1] mt-1 inline-flex h-2.5 w-2.5 shrink-0 rounded-full {{ $loop->last ? 'bg-accent' : 'bg-line-strong' }}"></span>
                            @unless ($loop->last)
                                <span class="absolute top-3 bottom-0 left-[6px] w-px bg-line" aria-hidden="true"></span>
                            @endunless
                            <span class="min-w-0">
                                <span class="block text-[12.5px] font-medium text-ink">{{ \Illuminate\Support\Str::headline($entry->to_status) }}</span>
                                <span class="block text-[11.5px] text-ink-muted">{{ $entry->created_at?->format('d M Y, h:i A') }}</span>
                            </span>
                        </li>
                    @empty
                        <li class="flex gap-3">
                            <span class="mt-1 inline-flex h-2.5 w-2.5 shrink-0 rounded-full bg-accent"></span>
                            <span class="text-[12.5px] font-medium text-ink">{{ \Illuminate\Support\Str::headline((string) $order->status) }}</span>
                        </li>
                    @endforelse
                </ol>
            </section>
        </div>
    </div>
</x-layouts.account>
