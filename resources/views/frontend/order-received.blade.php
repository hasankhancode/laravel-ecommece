<x-layouts.frontend :title="__('Order received')">
    @php
        $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
        $discount = max((float) $order->subtotal + (float) $order->delivery_charge - (float) $order->total, 0);
    @endphp

    <section class="mx-auto w-full max-w-[900px] px-3 pt-6 pb-12 sm:px-5 lg:pt-10">
        <div class="rounded-md border border-line bg-white p-5 text-center shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-8">
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-[#1b7f4b]/10 text-[#1b7f4b]">
                <x-frontend.icon name="check" :size="28" />
            </span>

            <h1 class="mt-4 text-[22px] font-semibold tracking-[-0.02em] text-[var(--store-ink)] sm:text-[26px]">
                {{ __('Thank you, :name!', ['name' => $order->name]) }}
            </h1>
            <p class="mt-1.5 text-[13.5px] leading-relaxed text-ink-soft">
                {{ __('Your order is received. We will call you on :phone to confirm.', ['phone' => $order->phone]) }}
            </p>

            <p class="mt-3 inline-flex items-center gap-2 rounded-full bg-paper px-3 py-1.5 text-[12.5px] font-medium text-ink">
                {{ __('Order') }}
                <span class="font-mono font-semibold">#{{ str_pad((string) $order->id, 6, '0', STR_PAD_LEFT) }}</span>
            </p>
        </div>

        <div class="mt-5 rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6">
            <h2 class="text-[15px] font-semibold text-[var(--store-ink)]">{{ __('Order details') }}</h2>

            <ul class="mt-3 flex flex-col gap-2 border-b border-line pb-3 text-[13.5px]">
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

            <div class="mt-3 flex flex-col gap-2 text-[13.5px]">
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
                        <span>
                            {{ __('Discount') }}
                            @if ($order->coupon !== null)
                                <span class="text-[12px]">· {{ $order->coupon->code }}</span>
                            @endif
                        </span>
                        <span class="font-medium">−{{ $money($discount) }}</span>
                    </div>
                @endif
            </div>

            <div class="mt-3 flex items-center justify-between gap-3 border-t border-line pt-3">
                <span class="text-[14px] font-semibold text-ink">{{ __('Total') }}</span>
                <span class="text-[18px] font-bold text-accent">{{ $money((float) $order->total) }}</span>
            </div>

            <div class="mt-4 grid gap-3 border-t border-line pt-4 text-[13px] sm:grid-cols-2">
                <p class="leading-relaxed text-ink-soft">
                    <span class="block text-[11.5px] uppercase tracking-[0.08em] text-ink-muted">{{ __('Deliver to') }}</span>
                    <span class="mt-1 block text-ink">{{ $order->address }}</span>
                </p>
                <p class="leading-relaxed text-ink-soft">
                    <span class="block text-[11.5px] uppercase tracking-[0.08em] text-ink-muted">{{ __('Payment') }}</span>
                    <span class="mt-1 block text-ink">{{ __('Cash on delivery') }}</span>
                    @if (filled($order->note))
                        <span class="mt-2 block text-[12.5px] text-ink-muted">{{ __('Note: :note', ['note' => $order->note]) }}</span>
                    @endif
                </p>
            </div>
        </div>

        <a
            href="{{ route('frontend.search') }}"
            class="mt-5 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-md border border-accent bg-accent px-4 text-[13.5px] font-semibold text-white transition-colors hover:bg-accent-hover sm:w-auto"
        >
            {{ __('Continue shopping') }}
            <x-frontend.icon name="arrow" :size="16" />
        </a>
    </section>
</x-layouts.frontend>
