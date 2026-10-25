@php
    /*
     | On a failed submit the browser decides what stays checked, so the model's
     | current selection is only the default when the form has not been sent yet.
     */
    $default = $errors->any() ? [] : ($role?->permissions->pluck('id')->all() ?? []);

    $selected = collect(old('permissions', $default))
        ->map(fn ($id): int => (int) $id)
        ->all();

    $locked = (bool) $role?->isSuperAdmin();
@endphp

<form method="POST" action="{{ $action }}" class="mx-auto max-w-[46rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Details')">
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin.field :label="__('Name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    :value="old('name', $role?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            <x-admin.field :label="__('Slug')" name="slug">
                <x-admin.input
                    id="slug"
                    name="slug"
                    :value="old('slug', $role?->slug)"
                    :invalid="$errors->has('slug')"
                    aria-describedby="slug-error"
                    :disabled="$locked"
                />
            </x-admin.field>

            <x-admin.field :label="__('Description')" name="description" class="sm:col-span-2">
                <x-admin.textarea
                    id="description"
                    name="description"
                    rows="2"
                    :invalid="$errors->has('description')"
                    aria-describedby="description-error"
                >{{ old('description', $role?->description) }}</x-admin.textarea>
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card
        :title="__('Permissions')"
        :description="$locked ? __('Every permission is always on for this role.') : null"
    >
        @if ($permissionGroups->isEmpty())
            <x-admin.empty-state :title="__('No permissions exist yet.')">
                <x-slot:actions>
                    <x-admin.button :href="route('admin.permissions.create')" size="sm">{{ __('Add permission') }}</x-admin.button>
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-3">
                @foreach ($permissionGroups as $group => $permissions)
                    <fieldset data-check-scope class="rounded-admin border border-line">
                        <legend class="sr-only">{{ $group }}</legend>

                        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-2.5">
                            <span class="label-micro text-ink-muted">{{ $group }}</span>

                            @unless ($locked)
                                <button
                                    type="button"
                                    data-check-all
                                    class="rounded-admin px-2 py-1 text-[12px] font-medium text-accent transition-colors hover:bg-accent-soft focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                >
                                    {{ __('Toggle all') }}
                                </button>
                            @endunless
                        </div>

                        <div class="grid gap-2 px-4 py-3.5 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($permissions as $permission)
                                <x-admin.checkbox
                                    :id="'permission-'.$permission->id"
                                    :name="$locked ? null : 'permissions[]'"
                                    :value="$permission->id"
                                    :label="$permission->name"
                                    :checked="$locked || in_array($permission->id, $selected, true)"
                                    :disabled="$locked"
                                />
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.roles.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
