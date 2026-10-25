@php
    $selectedRoles = collect(old('roles', []))
        ->map(fn ($id): int => (int) $id)
        ->all();
@endphp

<x-layouts.admin :title="__('Add staff')">
    <form method="POST" action="{{ route('admin.admins.store') }}" class="mx-auto max-w-[46rem] space-y-6">
        @csrf

        <x-admin.page-header :title="__('Add staff')" />

        <x-admin.card :title="__('Account')">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="__('Name')" name="name">
                    <x-admin.input
                        id="name"
                        name="name"
                        :value="old('name')"
                        :invalid="$errors->has('name')"
                        aria-describedby="name-error"
                        autofocus
                    />
                </x-admin.field>

                <x-admin.field :label="__('Position')" name="position">
                    <x-admin.input
                        id="position"
                        name="position"
                        :value="old('position')"
                        :invalid="$errors->has('position')"
                        aria-describedby="position-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Email address')" name="email" class="sm:col-span-2">
                    <x-admin.input
                        id="email"
                        name="email"
                        type="email"
                        autocomplete="off"
                        :value="old('email')"
                        :invalid="$errors->has('email')"
                        aria-describedby="email-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Password')" name="password">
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
            </div>
        </x-admin.card>

        <x-admin.card :title="__('Roles')">
            <fieldset>
                <legend class="sr-only">{{ __('Roles') }}</legend>

                @error('roles')
                    <x-admin.alert variant="danger" class="mb-4">{{ $message }}</x-admin.alert>
                @enderror

                @if ($roles->isEmpty())
                    <x-admin.empty-state :title="__('No roles exist yet.')">
                        <x-slot:actions>
                            <x-admin.button :href="route('admin.roles.create')" size="sm">{{ __('Add role') }}</x-admin.button>
                        </x-slot:actions>
                    </x-admin.empty-state>
                @else
                    <div class="space-y-3">
                        @foreach ($roles as $role)
                            <div class="flex items-start justify-between gap-4 rounded-admin border border-line px-4 py-3">
                                <div class="min-w-0">
                                    <x-admin.checkbox
                                        :id="'role-'.$role->id"
                                        name="roles[]"
                                        :value="$role->id"
                                        :label="$role->name"
                                        :checked="in_array($role->id, $selectedRoles, true)"
                                    />

                                    @if ($role->description !== null)
                                        <p class="mt-[6px] pl-[26px] text-[12px] leading-snug text-ink-muted">{{ $role->description }}</p>
                                    @endif
                                </div>

                                @if ($role->isSuperAdmin())
                                    <x-admin.badge variant="accent">{{ __('Full access') }}</x-admin.badge>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </fieldset>
        </x-admin.card>

        <div data-save-bar class="sticky bottom-0 z-10 flex items-center gap-2 border-t border-line bg-canvas py-4">
            <x-admin.button type="submit">{{ __('Add staff account') }}</x-admin.button>
            <x-admin.button :href="route('admin.admins.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
        </div>
    </form>
</x-layouts.admin>
