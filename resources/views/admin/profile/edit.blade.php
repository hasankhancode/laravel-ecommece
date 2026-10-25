<x-layouts.admin :title="__('Profile')">
    <form method="POST" action="{{ route('admin.profile.update') }}" class="mx-auto max-w-[46rem] space-y-6">
        @csrf
        @method('PUT')

        <x-admin.page-header :title="__('Profile')" />

        <x-admin.card :title="__('Account')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="__('Name')" name="name">
                    <x-admin.input
                        id="name"
                        name="name"
                        :value="old('name', $admin->name)"
                        :invalid="$errors->has('name')"
                        aria-describedby="name-error"
                        autofocus
                    />
                </x-admin.field>

                <x-admin.field :label="__('Position')" name="position">
                    <x-admin.input
                        id="position"
                        name="position"
                        :value="old('position', $admin->position)"
                        :invalid="$errors->has('position')"
                        aria-describedby="position-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Email address')" name="email" class="sm:col-span-2">
                    <x-admin.input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="username"
                        :value="old('email', $admin->email)"
                        :invalid="$errors->has('email')"
                        aria-describedby="email-error"
                    />
                </x-admin.field>
            </div>
        </x-admin.card>

        <x-admin.card :title="__('Password')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="__('New password')" name="password">
                    <x-admin.input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="new-password"
                        :invalid="$errors->has('password')"
                        aria-describedby="password-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Confirm password')" name="password_confirmation">
                    <x-admin.input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :invalid="$errors->has('password')"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Current password')" name="current_password" class="sm:col-span-2">
                    <x-admin.input
                        id="current_password"
                        name="current_password"
                        type="password"
                        autocomplete="current-password"
                        :invalid="$errors->has('current_password')"
                        aria-describedby="current_password-error"
                    />
                </x-admin.field>
            </div>
        </x-admin.card>

        <div data-save-bar class="sticky bottom-0 z-10 flex items-center gap-2 border-t border-line bg-canvas py-4">
            <x-admin.button type="submit">{{ __('Save changes') }}</x-admin.button>
            <x-admin.button :href="route('admin.dashboard')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
        </div>
    </form>
</x-layouts.admin>
