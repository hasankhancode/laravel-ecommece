<x-layouts.frontend :title="__('Create an account')">
    <section class="mx-auto w-full max-w-[440px] px-3 pt-8 pb-12 sm:px-5 lg:pt-12">
        <div class="rounded-md border border-line bg-white p-6 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-8">
            <h1 class="display text-[25px] leading-tight">{{ __('Create an account') }}</h1>
            <p class="mt-1.5 text-[13px] leading-relaxed text-ink-muted">
                {{ __('Use the same phone you order with, and your past orders will be here.') }}
            </p>

            <form method="POST" action="{{ route('frontend.account.register.store') }}" class="mt-5">
                @csrf

                <div>
                    <label for="name" class="text-[12.5px] font-medium text-ink-soft">{{ __('Your name') }}</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        required
                        maxlength="255"
                        autocomplete="name"
                        placeholder="{{ __('e.g. Rina Akter') }}"
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @error('name') border-[#b42318] @enderror"
                    >
                    @error('name')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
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
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors placeholder:text-ink-muted focus:border-accent @error('phone') border-[#b42318] @enderror"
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
                        autocomplete="new-password"
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('password') border-[#b42318] @enderror"
                    >
                    @error('password')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
                    <label for="password_confirmation" class="text-[12.5px] font-medium text-ink-soft">{{ __('Confirm password') }}</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent"
                    >
                </div>

                <button
                    type="submit"
                    class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-md border border-accent bg-accent px-4 text-[13.5px] font-semibold text-white shadow-sm transition-colors hover:bg-accent-hover"
                >{{ __('Create account') }}</button>
            </form>

            <p class="mt-4 border-t border-line pt-4 text-center text-[12.5px] text-ink-soft">
                {{ __('Already have an account?') }}
                <a href="{{ route('frontend.account.login') }}" class="font-semibold text-accent hover:underline">{{ __('Log in') }}</a>
            </p>
        </div>
    </section>
</x-layouts.frontend>
