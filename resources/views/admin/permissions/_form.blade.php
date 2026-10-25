<form method="POST" action="{{ $action }}" class="mx-auto max-w-[46rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Details')">
        <div class="space-y-5">
            <x-admin.field :label="__('Name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    :value="old('name', $permission?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            <x-admin.field :label="__('Slug')" name="slug">
                <x-admin.input
                    id="slug"
                    name="slug"
                    placeholder="orders.view"
                    :value="old('slug', $permission?->slug)"
                    :invalid="$errors->has('slug')"
                    aria-describedby="slug-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Group')" name="group">
                <x-admin.input
                    id="group"
                    name="group"
                    list="permission-groups"
                    :value="old('group', $permission?->group)"
                    :invalid="$errors->has('group')"
                    aria-describedby="group-error"
                />

                <datalist id="permission-groups">
                    @foreach ($groups as $group)
                        <option value="{{ $group }}"></option>
                    @endforeach
                </datalist>
            </x-admin.field>

            <x-admin.field :label="__('Description')" name="description">
                <x-admin.textarea
                    id="description"
                    name="description"
                    rows="2"
                    :invalid="$errors->has('description')"
                    aria-describedby="description-error"
                >{{ old('description', $permission?->description) }}</x-admin.textarea>
            </x-admin.field>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.permissions.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
