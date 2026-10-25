<x-layouts.account :title="__('Profile')">
    <div class="grid items-start gap-4 lg:grid-cols-2">
        <section class="rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6" aria-labelledby="profile-details">
            <h2 id="profile-details" class="text-[14px] font-semibold text-ink">{{ __('Your details') }}</h2>

            <form method="POST" action="{{ route('frontend.account.profile.update') }}" class="mt-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="text-[12.5px] font-medium text-ink-soft">{{ __('Name') }}</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $customer->name) }}"
                        required
                        maxlength="255"
                        autocomplete="name"
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('name') border-[#b42318] @enderror"
                    >
                    @error('name')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
                    <span class="text-[12.5px] font-medium text-ink-soft">{{ __('Phone number') }}</span>
                    <p class="mt-1.5 flex h-11 items-center rounded-md border border-line bg-paper px-3 text-[14px] text-ink-muted">
                        {{ $customer->phone }}
                    </p>
                    <p class="mt-1 text-[11.5px] text-ink-muted">{{ __('Your orders are linked to this number. Contact the shop to change it.') }}</p>
                </div>

                <div class="mt-4">
                    <span class="text-[12.5px] font-medium text-ink-soft">{{ __('Member since') }}</span>
                    <p class="mt-1.5 text-[13px] text-ink">{{ $customer->created_at?->format('d M Y') }}</p>
                </div>

                <button
                    type="submit"
                    class="mt-5 inline-flex min-h-10 items-center justify-center rounded-md border border-accent bg-accent px-4 text-[13px] font-semibold text-white transition-colors hover:bg-accent-hover"
                >{{ __('Save profile') }}</button>
            </form>
        </section>

        <section class="rounded-md border border-line bg-white p-5 shadow-[0_1px_3px_rgba(16,24,40,0.06)] sm:p-6" aria-labelledby="profile-password">
            <h2 id="profile-password" class="text-[14px] font-semibold text-ink">{{ __('Change password') }}</h2>

            <form method="POST" action="{{ route('frontend.account.profile.password') }}" class="mt-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="text-[12.5px] font-medium text-ink-soft">{{ __('Current password') }}</label>
                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 h-11 w-full rounded-md border border-line bg-white px-3 text-[14px] text-ink outline-none transition-colors focus:border-accent @error('current_password') border-[#b42318] @enderror"
                    >
                    @error('current_password')
                        <p class="mt-1 text-[12px] text-[#b42318]" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
                    <label for="password" class="text-[12.5px] font-medium text-ink-soft">{{ __('New password') }}</label>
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
                    <label for="password_confirmation" class="text-[12.5px] font-medium text-ink-soft">{{ __('Confirm new password') }}</label>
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
                    class="mt-5 inline-flex min-h-10 items-center justify-center rounded-md border border-accent bg-white px-4 text-[13px] font-semibold text-accent transition-colors hover:bg-accent hover:text-white"
                >{{ __('Change password') }}</button>
            </form>
        </section>
    </div>
</x-layouts.account>
