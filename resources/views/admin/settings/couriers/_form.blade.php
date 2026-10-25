@php
    // A checkbox sends nothing when it is clear, so the stored flag is the default only on
    // a first render; after a refusal the payload is the truth.
    $reposted = $errors->any();
    $active = $reposted ? old('active') !== null : ($courier?->active ?? true);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mx-auto max-w-[46rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Courier')">
        <div class="space-y-5">
            <x-admin.field :label="__('Name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    placeholder="{{ __('Steadfast') }}"
                    :value="old('name', $courier?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            <x-admin.field :label="__('Logo')" name="logo" :hint="__('Optional, scaled to fit 480 × 240')">
                @if ($courier?->logoUrl() !== null)
                    <img
                        src="{{ $courier->logoUrl() }}"
                        alt=""
                        width="240"
                        height="120"
                        decoding="async"
                        class="max-h-24 w-auto rounded-admin border border-line bg-canvas object-contain p-1"
                    />
                @endif

                <input
                    type="file"
                    id="logo"
                    name="logo"
                    accept="image/jpeg,image/png,image/webp"
                    @if ($errors->has('logo')) aria-invalid="true" aria-describedby="logo-error" @endif
                    class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none"
                />
            </x-admin.field>

            <div class="divide-y divide-line">
                <x-admin.checkbox
                    :label="__('Active')"
                    name="active"
                    id="active"
                    :checked="$active"
                    layout="row"
                />
            </div>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.settings.couriers.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
