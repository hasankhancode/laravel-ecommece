<x-layouts.admin-auth :title="__('Reset password')">
    <div class="w-full max-w-[24rem] rounded-admin border border-line bg-surface p-8 shadow-card">
        <h1 class="text-[20px] leading-tight font-semibold tracking-[-0.01em] text-ink">
            {{ __('Reset password') }}
        </h1>

        @if ($expired)
            <p class="mt-2 text-[13px] leading-relaxed text-ink-soft">
                {{ __('This link is no longer valid. A reset link works once, and stops working :minutes minutes after it is sent.', ['minutes' => (int) config('auth.passwords.admins.expire')]) }}
            </p>

            <div class="mt-6 space-y-4">
                <x-admin.button :href="route('admin.password.request')" class="w-full">
                    {{ __('Request a new link') }}
                </x-admin.button>

                <p class="text-center text-[13px]">
                    <a
                        href="{{ route('admin.login') }}"
                        class="rounded-admin font-medium text-accent transition-colors hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        {{ __('Back to sign in') }}
                    </a>
                </p>
            </div>
        @else
            <form method="POST" action="{{ route('admin.password.update') }}" class="mt-6 space-y-5" novalidate>
                @csrf

                {{-- Spent on submit; the address it belongs to is held by the session. --}}
                <input type="hidden" name="token" value="{{ $token }}" />

                {{-- The account this link was sent to, shown but not offered for editing. --}}
                <div class="space-y-1.5">
                    <span class="text-[13px] font-medium text-ink">{{ __('Email address') }}</span>
                    <p class="text-[15px] leading-relaxed break-all text-ink">{{ $email }}</p>
                </div>

                <x-admin.field :label="__('New password')" name="password">
                    <x-admin.input
                        id="password"
                        name="password"
                        type="password"
                        :invalid="$errors->has('password')"
                        aria-describedby="password-error"
                        autocomplete="new-password"
                        autofocus
                    />
                </x-admin.field>

                <x-admin.field :label="__('Confirm new password')" name="password_confirmation">
                    <x-admin.input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                    />
                </x-admin.field>

                <x-admin.button type="submit" class="w-full">{{ __('Set password') }}</x-admin.button>
            </form>
        @endif
    </div>
</x-layouts.admin-auth>
