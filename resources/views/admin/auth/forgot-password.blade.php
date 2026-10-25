<x-layouts.admin-auth :title="__('Forgot password')">
    <div class="w-full max-w-[24rem] rounded-admin border border-line bg-surface p-8 shadow-card">
        <h1 class="text-[20px] leading-tight font-semibold tracking-[-0.01em] text-ink">
            {{ __('Forgot password') }}
        </h1>

        <form method="POST" action="{{ route('admin.password.email') }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <x-admin.field :label="__('Email address')" name="email">
                <x-admin.input
                    id="email"
                    name="email"
                    type="email"
                    :value="old('email')"
                    :invalid="$errors->has('email')"
                    aria-describedby="email-error"
                    autocomplete="username"
                    inputmode="email"
                    autofocus
                />
            </x-admin.field>

            <x-admin.button type="submit" class="w-full">{{ __('Email me a reset link') }}</x-admin.button>
        </form>

        <p class="mt-5 text-center text-[13px]">
            <a
                href="{{ route('admin.login') }}"
                class="rounded-admin font-medium text-accent transition-colors hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
            >
                {{ __('Back to sign in') }}
            </a>
        </p>
    </div>
</x-layouts.admin-auth>
