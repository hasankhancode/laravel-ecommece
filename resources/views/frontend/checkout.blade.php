<x-layouts.frontend :title="__('Checkout')">
    <section class="mx-auto w-full max-w-[1440px] px-3 pt-5 pb-24 sm:px-5 sm:pb-10 lg:px-10 lg:pt-7">
        <h1 class="display text-[24px] leading-tight sm:text-[28px] lg:text-[32px]">{{ __('Checkout') }}</h1>

        @error('g-recaptcha-response')
            <p class="mt-3 rounded-md border border-[#fecdca] bg-[#fef3f2] px-3 py-2 text-[12.5px] text-[#b42318]" role="alert">{{ $message }}</p>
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
            class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1.55fr)_minmax(0,1fr)] lg:gap-7"
        >
            @csrf

            @if ($recaptchaSiteKey)
                <input type="hidden" name="g-recaptcha-response" data-recaptcha-token>
            @endif

            <div class="rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6">
                <h2 class="text-[15px] font-semibold text-[var(--store-ink)]">{{ __('Delivery details') }}</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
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
                            class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('name') border-[#b42318] @enderror"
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
                            class="mt-1.5 h-11 w-full rounded-md border border-line px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @if ($customer !== null) bg-paper text-ink-muted @else bg-white @endif @error('phone') border-[#b42318] @enderror"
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
                        class="mt-1.5 w-full rounded-md border border-line bg-white px-3 py-2.5 text-[14px] leading-relaxed text-ink outline-none transition-colors focus:border-accent @error('address') border-[#b42318] @enderror"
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
                            class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('delivery_area_id') border-[#b42318] @enderror"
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
                            class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent"
                        >
                    </div>
                </div>

                @error('coupon_code')
                    <p class="mt-4 rounded-md border border-[#b42318]/30 bg-[#b42318]/5 px-3 py-2 text-[12.5px] text-[#b42318]" role="alert">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <aside class="lg:sticky lg:top-28" data-checkout-summary>
                @include('frontend._checkout-summary', ['summary' => $summary, 'area' => $area])
            </aside>
        </form>
    </section>
</x-layouts.frontend>
