@php
    $currentIcon = $category?->iconUrl();
    $selectedParent = old('parent_id', $category?->parent_id);
    $selectedStatus = old('status', $category?->status ?? \App\Models\Category::STATUS_ACTIVE);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mx-auto max-w-[46rem] space-y-6">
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
                    data-slug-source="slug"
                    :value="old('name', $category?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            <x-admin.field :label="__('Slug')" name="slug">
                <x-admin.input
                    id="slug"
                    name="slug"
                    placeholder="electronics-gadgets"
                    :value="old('slug', $category?->slug)"
                    :invalid="$errors->has('slug')"
                    aria-describedby="slug-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Sits under')" name="parent_id">
                <x-admin.select
                    id="parent_id"
                    name="parent_id"
                    :invalid="$errors->has('parent_id')"
                    aria-describedby="parent_id-error"
                >
                    <option value="">{{ __('Nothing, this is a top level category') }}</option>

                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) $selectedParent === (string) $parent->id)>
                            {{ str_repeat("\u{00A0}\u{00A0}\u{00A0}", $parent->depth - 1) }}{{ $parent->name }} ({{ $parent->levelLabel() }})
                        </option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>

            <x-admin.field :label="__('Status')" name="status">
                <x-admin.select
                    id="status"
                    name="status"
                    :invalid="$errors->has('status')"
                    aria-describedby="status-error"
                >
                    <option value="active" @selected($selectedStatus === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($selectedStatus === 'inactive')>{{ __('Inactive') }}</option>
                </x-admin.select>
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Icon')">
        <div class="flex flex-wrap items-start gap-5">
            @if ($currentIcon !== null)
                <img
                    src="{{ $currentIcon }}"
                    alt=""
                    width="56"
                    height="56"
                    decoding="async"
                    class="size-14 shrink-0 rounded-admin border border-line bg-canvas object-cover"
                />
            @endif

            <div class="min-w-[16rem] flex-1 space-y-1.5">
                <label for="icon" class="block text-[13px] font-medium text-ink">
                    {{ $currentIcon === null ? __('Upload an icon') : __('Replace the icon') }}
                </label>

                <input
                    type="file"
                    id="icon"
                    name="icon"
                    accept="image/jpeg,image/png,image/webp"
                    @if ($errors->has('icon')) aria-invalid="true" aria-describedby="icon-error" @endif
                    class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none"
                />

                <p
                    id="icon-error"
                    @if (! $errors->has('icon')) hidden @endif
                    class="text-[13px] leading-relaxed text-danger"
                >{{ $errors->first('icon') }}</p>
            </div>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.categories.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
