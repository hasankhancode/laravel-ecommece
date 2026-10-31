@php
    $lines = app(\App\Frontend\Cart::class)->lines();
    $money = fn (float $value): string => '৳'.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);
@endphp

<div class="border border-line bg-white">
    <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
        <h2 class="text-[15px] font-semibold text-[var(--store-ink)]">{{ __('Order summary') }}</h2>
        <span class="text-[11.5px] font-medium text-ink-muted">{{ trans_choice(':count item|:count items', $lines->count(), ['count' => $lines->count()]) }}</span>
    </div>

    <div class="px-5 py-4">
        <ul class="flex flex-col gap-4">
            @forelse ($lines as $line)
                @php
                    $photo = $line['product']->thumbnail();
                @endphp

                <li
                    class="flex items-start gap-3"
                    data-checkout-line
                    data-quantity="{{ $line['quantity'] }}"
                    data-variant-id="{{ $line['variant']?->getKey() }}"
                    data-update-url="{{ route('frontend.cart.update', $line['product']) }}"
                    data-remove-url="{{ route('frontend.cart.destroy', $line['product']) }}"
                >
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden border border-line bg-[#f8f8f8]">
                        @if ($photo !== null)
                            <img
                                src="{{ $photo->thumbUrl() }}"
                                alt=""
                                width="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                                height="{{ \App\Models\Product::THUMBNAIL_SIZE }}"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-contain p-1"
                            >
                        @endif
                    </span>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="line-clamp-2 text-[12.5px] font-medium leading-snug text-ink">{{ $line['product']->name }}</p>
                                @if (filled($line['variant_name']))
                                    <p class="mt-0.5 text-[11px] leading-snug text-ink-muted">{{ $line['variant_name'] }}</p>
                                @endif
                            </div>

                            <button
                                type="button"
                                data-checkout-remove
                                aria-label="{{ __('Remove :name', ['name' => $line['product']->name]) }}"
                                class="-mt-1 -mr-1 inline-flex h-6 w-6 shrink-0 items-center justify-center text-ink-muted transition-colors hover:bg-paper-deep hover:text-ink"
                            >
                                <x-frontend.icon name="close" :size="13" />
                            </button>
                        </div>

                        <div class="mt-2 flex items-center justify-between gap-2">
                            <div class="inline-flex items-stretch overflow-hidden border border-line bg-white">
                                <button
                                    type="button"
                                    data-checkout-down
                                    aria-label="{{ __('Decrease quantity') }}"
                                    class="flex h-7 w-7 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
                                >
                                    <x-frontend.icon name="minus" :size="12" />
                                </button>
                                <span class="flex min-w-7 items-center justify-center px-1 text-[12px] font-semibold text-ink [font-variant-numeric:tabular-nums]">{{ $line['quantity'] }}</span>
                                <button
                                    type="button"
                                    data-checkout-up
                                    aria-label="{{ __('Increase quantity') }}"
                                    class="flex h-7 w-7 shrink-0 items-center justify-center text-ink-soft transition-colors hover:bg-paper-deep disabled:opacity-40"
                                >
                                    <x-frontend.icon name="plus" :size="12" />
                                </button>
                            </div>

                            <span class="shrink-0 text-[12.5px] font-semibold text-ink">{{ $money((float) $line['total']) }}</span>
                        </div>
                    </div>
                </li>
            @empty
                <li class="py-1 text-[12.5px] text-ink-muted">{{ __('Your bag is empty.') }}</li>
            @endforelse
        </ul>
    </div>

    <div class="border-t border-line px-5 py-4">
        <div class="flex flex-col gap-2.5 text-[13px]">
            <div class="flex items-center justify-between gap-3">
                <span class="text-ink-soft">{{ __('Subtotal') }}</span>
                <span class="font-medium text-ink">{{ $money($summary['subtotal']) }}</span>
            </div>

            <div class="flex items-center justify-between gap-3">
                <span class="text-ink-soft">
                    {{ __('Delivery') }}
                    @if ($area !== null)
                        <span class="text-[11.5px] text-ink-muted">· {{ $area->name }}</span>
                    @endif
                </span>
                <span class="font-medium text-ink">
                    @if ($summary['free_delivery'])
                        <span class="text-[12px] font-semibold text-[#1b7f4b]">{{ __('Free') }}</span>
                    @else
                        {{ $money($summary['delivery']) }}
                    @endif
                </span>
            </div>

            @if ($summary['discount'] > 0 || $summary['coupon'] !== null)
                <div class="flex items-center justify-between gap-3 text-[#1b7f4b]">
                    <span>
                        {{ __('Discount') }}
                        @if ($summary['coupon'] !== null)
                            <span class="text-[11.5px]">· {{ $summary['coupon']->code }}</span>
                        @endif
                    </span>
                    <span class="font-medium">−{{ $money($summary['discount']) }}</span>
                </div>
            @endif
        </div>

        <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-line pt-4">
            <span class="text-[14px] font-semibold text-ink">{{ __('Total') }}</span>
            <span class="text-[22px] font-bold leading-none text-accent">{{ $money($summary['total']) }}</span>
        </div>
    </div>

    <div class="border-t border-line px-5 py-4">
        <label for="coupon_code" class="text-[12px] font-medium text-ink-soft">{{ __('Coupon code') }}</label>

        <div class="mt-1.5 flex gap-2">
            <input
                type="text"
                id="coupon_code"
                name="coupon_code"
                data-coupon-input
                value="{{ $summary['code'] }}"
                maxlength="64"
                autocomplete="off"
                placeholder="{{ __('Enter code') }}"
                class="h-10 w-full min-w-0 border border-line bg-white px-3 text-[13px] uppercase text-ink outline-none transition-colors placeholder:normal-case placeholder:text-ink-muted focus:border-accent"
            >

            @if ($summary['code'] !== null)
                <button
                    type="button"
                    data-coupon-remove
                    class="inline-flex h-10 shrink-0 items-center justify-center border border-line bg-white px-3 text-[12px] font-semibold text-ink-soft transition-colors hover:border-accent hover:text-accent"
                >
                    {{ __('Remove') }}
                </button>
            @else
                <button
                    type="button"
                    data-coupon-apply
                    class="inline-flex h-10 shrink-0 items-center justify-center border border-accent bg-white px-3 text-[12px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white"
                >
                    {{ __('Apply') }}
                </button>
            @endif
        </div>

        @if ($summary['coupon_error'] !== null)
            <p class="mt-1.5 text-[12px] leading-snug text-[#b42318]" role="alert">{{ $summary['coupon_error'] }}</p>
        @elseif ($summary['coupon'] !== null)
            <p class="mt-1.5 text-[12px] leading-snug text-[#1b7f4b]">{{ $summary['coupon']->discountLabel() }}</p>
        @endif
    </div>

    <div class="px-5 pb-5">
        <button
            type="submit"
            form="checkout-form"
            @disabled($summary['total'] <= 0)
            class="hidden min-h-12 w-full items-center justify-center gap-2 bg-accent px-4 text-[12.5px] font-semibold uppercase tracking-[0.08em] text-white transition-[background-color,transform] duration-150 hover:bg-accent-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50 sm:inline-flex"
        >
            <x-frontend.icon name="bag" :size="17" />
            {{ __('Place order') }}
            <span class="font-normal">· {{ $money($summary['total']) }}</span>
        </button>

        <p class="mt-2.5 hidden text-center text-[11.5px] leading-snug text-ink-muted sm:block">
            {{ __('Cash on delivery. Pay when the parcel reaches you.') }}
        </p>
    </div>
</div>

{{-- The mobile thumb reaches this without hunting for it: one bar, always in place. --}}
<div class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white p-3 sm:hidden">
    <button
        type="submit"
        form="checkout-form"
        @disabled($summary['total'] <= 0)
        class="flex min-h-12 w-full items-center justify-center gap-2 bg-accent px-4 text-[12.5px] font-semibold uppercase tracking-[0.08em] text-white transition-colors active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
    >
        <x-frontend.icon name="bag" :size="17" />
        {{ __('Place order') }}
        <span class="font-normal">· {{ $money($summary['total']) }}</span>
    </button>
</div>
