<x-layouts.frontend :title="__('Checkout')">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-5 pb-24 sm:px-5 sm:pb-10 lg:px-10 lg:pt-8">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line pb-4">
            <div>
                <h1 class="font-display text-[28px] font-medium leading-tight tracking-[-0.01em] sm:text-[34px] lg:text-[40px]">{{ __('Checkout') }}</h1>
                <p class="mt-1.5 text-[13px] text-ink-muted">{{ __('Cash on delivery. Delivery charge is added before you confirm.') }}</p>
            </div>

            <p class="inline-flex items-center gap-2 text-[12px] font-semibold text-[#1b7f4b]">
                <x-frontend.icon name="shield" :size="18" />
                {{ __('Secure checkout') }}
            </p>
        </div>

        @error('g-recaptcha-response')
            <p class="mt-4 border border-[#fecdca] bg-[#fef3f2] px-3 py-2 text-[12.5px] text-[#b42318]" role="alert">{{ $message }}</p>
        @enderror

        <form
            id="checkout-form"
            method="POST"
            action="{{ route('frontend.checkout.store') }}"
            data-checkout
            @if ($recaptchaSiteKey)
                data-recaptcha-site-key="{{ $recaptchaSiteKey }}"
            @endif
            data-summary-url="{{ route('frontend.checkout.summary') }}"
            data-coupon-apply-url="{{ route('frontend.checkout.coupon.apply') }}"
            data-coupon-remove-url="{{ route('frontend.checkout.coupon.remove') }}"
            class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:gap-8"
        >
            @csrf

            @if ($recaptchaSiteKey)
                <input type="hidden" name="g-recaptcha-response" data-recaptcha-token>
            @endif

            <div class="border border-line bg-white p-4 sm:p-6">
                <div class="border-b border-line pb-4">
                    <div class="flex items-center gap-2">
                        <x-frontend.icon name="truck" :size="18" class="text-accent" />
                        <h2 class="text-[15px] font-semibold text-[var(--store-ink)]">{{ __('Delivery details') }}</h2>
                    </div>
                    <p class="mt-1 text-[12px] text-ink-muted">{{ __('Where should we send your order?') }}</p>
                </div>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="text-[12.5px] font-medium text-ink-soft">{{ __('Your name') }}</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $customer?->name) }}"
                            required
                            maxlength="255"
                            autocomplete="name"
                            placeholder="{{ __('e.g. Rina Akter') }}"
                            class="mt-1.5 h-11 w-full border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @error('name') border-[#b42318] @enderror"
                        >
                        @error('name')
                            <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="text-[12.5px] font-medium text-ink-soft">{{ __('Phone') }}</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            data-checkout-phone
                            value="{{ old('phone', $customer?->phone) }}"
                            required
                            maxlength="32"
                            inputmode="tel"
                            autocomplete="tel"
                            @readonly($customer !== null)
                            placeholder="01XXXXXXXXX"
                            class="mt-1.5 h-11 w-full border border-line px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @if ($customer !== null) bg-paper text-ink-muted @else bg-white @endif @error('phone') border-[#b42318] @enderror"
                        >
                        @error('phone')
                            <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="mt-4">
                    <label for="address" class="text-[12.5px] font-medium text-ink-soft">{{ __('Full address') }}</label>
                    <textarea
                        id="address"
                        name="address"
                        rows="3"
                        required
                        maxlength="1000"
                        autocomplete="street-address"
                        placeholder="{{ __('House, road, area, city') }}"
                        class="mt-1.5 w-full border border-line bg-white px-3 py-2.5 text-[14px] leading-relaxed text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @error('address') border-[#b42318] @enderror"
                    >{{ old('address') }}</textarea>
                    @error('address')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="delivery_area_id" class="text-[12.5px] font-medium text-ink-soft">{{ __('Delivery area') }}</label>
                        <select
                            id="delivery_area_id"
                            name="delivery_area_id"
                            data-checkout-area
                            required
                            class="mt-1.5 h-11 w-full border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('delivery_area_id') border-[#b42318] @enderror"
                        >
                            <option value="">{{ __('Choose your area') }}</option>
                            @foreach ($areas as $deliveryArea)
                                <option
                                    value="{{ $deliveryArea->id }}"
                                    @selected((string) old('delivery_area_id') === (string) $deliveryArea->id)
                                >{{ $deliveryArea->name }} — ৳{{ number_format((float) $deliveryArea->charge, fmod((float) $deliveryArea->charge, 1.0) === 0.0 ? 0 : 2) }}</option>
                            @endforeach
                        </select>
                        @error('delivery_area_id')
                            <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="note" class="text-[12.5px] font-medium text-ink-soft">{{ __('Note (optional)') }}</label>
                        <input
                            type="text"
                            id="note"
                            name="note"
                            value="{{ old('note') }}"
                            maxlength="1000"
                            placeholder="{{ __('Landmark, preferred time…') }}"
                            class="mt-1.5 h-11 w-full border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent"
                        >
                    </div>
                </div>

                @error('coupon_code')
                    <p class="mt-4 border border-[#b42318]/30 bg-[#b42318]/5 px-3 py-2 text-[12.5px] text-[#b42318]" role="alert">
                        {{ $message }}
                    </p>
                @enderror

                <div class="mt-5 flex items-start gap-3 border-t border-line pt-4">
                    <x-frontend.icon name="shield" :size="18" class="mt-0.5 text-accent" />
                    <p class="text-[11.5px] leading-relaxed text-ink-muted">
                        {{ __('Your details are used only to deliver this order. We never ask for card or mobile banking PIN.') }}
                    </p>
                </div>
            </div>

            <aside class="lg:sticky lg:top-28" data-checkout-summary>
                @include('frontend._checkout-summary', ['summary' => $summary, 'area' => $area])
            </aside>
        </form>
    </section>
</x-layouts.frontend>
