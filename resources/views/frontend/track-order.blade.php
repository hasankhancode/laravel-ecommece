@php
    $order = $order ?? null;
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
    $invoiceNumber = $order?->getKey() !== null ? str_pad((string) $order->getKey(), 6, '0', STR_PAD_LEFT) : null;
    $history = $order?->statusHistories ?? collect();
    $currentStatus = $order?->status;
    $discount = $order !== null
        ? max((float) $order->subtotal + (float) $order->delivery_charge - (float) $order->total, 0)
        : 0;
@endphp

<x-layouts.frontend :title="__('Track your order')">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-5 pb-12 sm:px-5 lg:px-10 lg:pt-7">
        <nav aria-label="{{ __('Breadcrumb') }}" class="flex items-center gap-1 text-[12px] text-ink-muted">
            <a href="{{ route('home') }}" class="transition-colors hover:text-accent">{{ __('Home') }}</a>
            <span aria-hidden="true">›</span>
            <span class="text-ink">{{ __('Track order') }}</span>
        </nav>

        <h1 class="display mt-2 text-[26px] leading-tight sm:text-[30px]">{{ __('Track your order') }}</h1>
        <p class="mt-1 max-w-[48ch] text-[13px] leading-relaxed text-ink-muted">
            {{ __('Enter the invoice number from your order and the phone you used at checkout.') }}
        </p>

        <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,0.72fr)_minmax(0,1.28fr)] lg:gap-6">
            <aside class="rounded-md border border-line bg-[var(--store-cream)] p-5 sm:p-6 lg:p-7" aria-labelledby="tracking-help">
                <h2 id="tracking-help" class="display text-[22px] leading-tight text-[var(--store-ink)] sm:text-[24px]">
                    {{ __('What you need') }}
                </h2>

                <dl class="mt-5 space-y-5">
                    <div>
                        <dt class="text-[12px] font-semibold text-ink">{{ __('Invoice number') }}</dt>
                        <dd class="mt-1 max-w-[34ch] text-[12.5px] leading-relaxed text-ink-soft">
                            {{ __('On your order confirmation, for example #000012.') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[12px] font-semibold text-ink">{{ __('Phone number') }}</dt>
                        <dd class="mt-1 max-w-[34ch] text-[12.5px] leading-relaxed text-ink-soft">
                            {{ __('Use the same number you entered at checkout.') }}
                        </dd>
                    </div>
                </dl>

                <p class="mt-5 border-t border-line pt-4 text-[11.5px] leading-relaxed text-ink-muted">
                    {{ __('Both details must match before an order is shown.') }}
                </p>
            </aside>

            <form method="POST" action="{{ route('frontend.track-order.lookup') }}" class="rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6 lg:p-8">
                @csrf

                <h2 class="display text-[22px] leading-tight text-[var(--store-ink)] sm:text-[24px]">
                    {{ __('Look up your order') }}
                </h2>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="invoice" class="text-[12.5px] font-medium text-ink-soft">{{ __('Invoice number') }}</label>
                        <input
                            type="text"
                            id="invoice"
                            name="invoice"
                            value="{{ $invoice ?? '' }}"
                            required
                            maxlength="32"
                            autocomplete="off"
                            placeholder="#000012"
                            @if ($error ?? false) aria-invalid="true" aria-describedby="tracking-error" @endif
                            class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @if ($error ?? false) border-[#b42318] @endif"
                        >
                    </div>

                    <div>
                        <label for="phone" class="text-[12.5px] font-medium text-ink-soft">{{ __('Phone number') }}</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{{ $phone ?? '' }}"
                            required
                            maxlength="32"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="01XXXXXXXXX"
                            @if ($error ?? false) aria-invalid="true" aria-describedby="tracking-error" @endif
                            class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @if ($error ?? false) border-[#b42318] @endif"
                        >
                    </div>
                </div>

                @if ($error ?? false)
                    <p id="tracking-error" class="mt-4 rounded-md border border-[#b42318]/30 bg-[#b42318]/5 px-3 py-2 text-[12.5px] leading-relaxed text-[#b42318]" role="alert">
                        {{ $error }}
                    </p>
                @endif

                <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-accent bg-accent px-5 text-[13.5px] font-semibold text-white shadow-sm transition-colors hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent sm:w-auto"
                    >
                        <x-frontend.icon name="route" :size="17" />
                        {{ __('Track order') }}
                    </button>

                    <p class="text-[11.5px] leading-relaxed text-ink-muted">
                        {{ __('Only the matching order is shown.') }}
                    </p>
                </div>
            </form>
        </div>

        @if ($order !== null)
            <div class="mt-5 rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line pb-4">
                    <div>
                        <p class="text-[11.5px] uppercase tracking-[0.08em] text-ink-muted">{{ __('Invoice') }}</p>
                        <p class="mt-1 font-mono text-[17px] font-semibold text-ink">#{{ $invoiceNumber }}</p>
                        <p class="mt-0.5 text-[12px] text-ink-muted">
                            {{ __('Placed :date', ['date' => $order->created_at?->format('d M Y, h:i A')]) }}
                        </p>
                    </div>

                    <span class="rounded-full bg-accent-soft px-3 py-1.5 text-[11.5px] font-semibold uppercase tracking-[0.06em] text-accent">
                        {{ \Illuminate\Support\Str::headline((string) $currentStatus) }}
                    </span>
                </div>

                <section class="mt-4" aria-labelledby="tracking-history">
                    <h2 id="tracking-history" class="text-[13px] font-semibold text-ink">{{ __('Status history') }}</h2>

                    <ol class="mt-3 flex flex-col gap-0">
                        @forelse ($history as $entry)
                            <li class="relative flex gap-3 pb-4 pl-1 last:pb-0">
                                <span class="relative z-[1] mt-1 inline-flex h-2.5 w-2.5 shrink-0 rounded-full {{ $loop->last ? 'bg-accent' : 'bg-line-strong' }}"></span>
                                @unless ($loop->last)
                                    <span class="absolute top-3 bottom-0 left-[6px] w-px bg-line" aria-hidden="true"></span>
                                @endunless
                                <span class="min-w-0">
                                    <span class="block text-[13px] font-medium text-ink">{{ \Illuminate\Support\Str::headline($entry->to_status) }}</span>
                                    <span class="block text-[11.5px] text-ink-muted">{{ $entry->created_at?->format('d M Y, h:i A') }}</span>
                                </span>
                            </li>
                        @empty
                            <li class="flex gap-3">
                                <span class="mt-1 inline-flex h-2.5 w-2.5 shrink-0 rounded-full bg-accent"></span>
                                <span class="text-[13px] font-medium text-ink">{{ \Illuminate\Support\Str::headline((string) $currentStatus) }}</span>
                            </li>
                        @endforelse
                    </ol>
                </section>

                <section class="mt-5 border-t border-line pt-4" aria-labelledby="tracking-items">
                    <h2 id="tracking-items" class="text-[13px] font-semibold text-ink">{{ __('Items') }}</h2>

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
                </section>

                <section class="mt-4 border-t border-line pt-4" aria-labelledby="tracking-totals">
                    <h2 id="tracking-totals" class="sr-only">{{ __('Totals') }}</h2>

                    <div class="flex flex-col gap-2 text-[13.5px]">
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

                @if ($order->shipment !== null)
                    <section class="mt-4 rounded-md border border-line bg-paper p-4" aria-labelledby="tracking-courier">
                        <h2 id="tracking-courier" class="text-[12px] font-semibold uppercase tracking-[0.08em] text-ink-muted">{{ __('Courier') }}</h2>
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
        @endif
    </section>
</x-layouts.frontend>
