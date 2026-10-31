@php
    $settings = \App\Models\Setting::current();
    $digits = fn (?string $number): string => preg_replace('/\D+/', '', (string) $number) ?? '';
    $whatsapp = $settings->whatsapp_number ?: $settings->contact_phone;
@endphp

<x-layouts.frontend :title="__('Log in')">
    <section class="mx-auto w-full max-w-[440px] px-3 pt-8 pb-12 sm:px-5 lg:pt-12">
        <div class="border border-line bg-white p-6 sm:p-8">
            <h1 class="text-[26px] font-semibold leading-tight tracking-[-0.01em]">{{ __('Log in') }}</h1>
            <p class="mt-1.5 text-[13px] leading-relaxed text-ink-muted">
                {{ __('Use the phone number you gave at checkout.') }}
            </p>

            <form method="POST" action="{{ route('frontend.account.login.store') }}" class="mt-5">
                @csrf

                <div>
                    <label for="phone" class="text-[12.5px] font-medium text-ink-soft">{{ __('Phone number') }}</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        required
                        maxlength="32"
                        inputmode="tel"
                        autocomplete="tel"
                        placeholder="01XXXXXXXXX"
                        class="mt-1.5 h-11 w-full border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @error('phone') border-[#b42318] @enderror"
                    >
                    @error('phone')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
                    <label for="password" class="text-[12.5px] font-medium text-ink-soft">{{ __('Password') }}</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 h-11 w-full border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('password') border-[#b42318] @enderror"
                    >
                    @error('password')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <label class="mt-4 inline-flex cursor-pointer items-center gap-2 text-[12.5px] text-ink-soft">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="h-4 w-4 rounded border-line accent-[var(--color-accent)]"
                    >
                    {{ __('Keep me signed in') }}
                </label>

                <button
                    type="submit"
                    class="mt-5 inline-flex min-h-11 w-full items-center justify-center border border-accent bg-accent px-4 text-[13.5px] font-semibold text-white transition-colors hover:bg-accent-hover"
                >{{ __('Log in') }}</button>
            </form>

            <p class="mt-4 border-t border-line pt-4 text-center text-[12.5px] text-ink-soft">
                {{ __('New here?') }}
                <a href="{{ route('frontend.account.register') }}" class="font-semibold text-accent hover:underline">{{ __('Create an account') }}</a>
            </p>

            <p class="mt-2 text-center text-[11.5px] leading-relaxed text-ink-muted">
                {{ __('Forgot your password?') }}
                @if (filled($whatsapp))
                    <a
                        href="https://wa.me/{{ $digits($whatsapp) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-accent hover:underline"
                    >{{ __('Message us on WhatsApp') }}</a>
                @elseif (filled($settings->contact_phone))
                    <a href="tel:{{ $digits($settings->contact_phone) }}" class="font-semibold text-accent hover:underline">{{ __('Call the shop') }}</a>
                @endif
                {{ __('and we will reset it for you.') }}
            </p>
        </div>
    </section>
</x-layouts.frontend>
