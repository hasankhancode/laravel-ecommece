@php
    /*
     | On a failed submit the browser decides what stays checked, so the account's
     | current roles are only the default when the form has not been sent yet.
     */
    $default = $errors->any() ? [] : $admin->roles->pluck('id')->all();

    $selectedRoles = collect(old('roles', $default))
        ->map(fn ($id): int => (int) $id)
        ->all();
@endphp

<x-layouts.admin :title="$admin->name">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header
            :title="$admin->name"
            :description="$admin->email"
        />

        <form method="POST" action="{{ route('admin.admins.update', $admin) }}" class="mx-auto max-w-[46rem] space-y-6">
            @csrf
            @method('PUT')

            <x-admin.card :title="__('Details')">
                <x-admin.field :label="__('Position')" name="position">
                    <x-admin.input
                        id="position"
                        name="position"
                        :value="old('position', $admin->position)"
                        :invalid="$errors->has('position')"
                        aria-describedby="position-error"
                    />
                </x-admin.field>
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

            <div class="flex items-center gap-2">
                <x-admin.button type="submit">{{ __('Save changes') }}</x-admin.button>
                <x-admin.button :href="route('admin.admins.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
            </div>
        </form>
    </div>
</x-layouts.admin>
