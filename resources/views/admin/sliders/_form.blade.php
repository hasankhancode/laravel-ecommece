@php
    $currentImage = $slider?->thumbUrl();
    $currentMobile = $slider?->hasMobileImage() ? $slider->mobileUrl() : null;
    $selectedStatus = old('status', $slider?->status ?? \App\Models\Slider::STATUS_ACTIVE);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="mx-auto max-w-[46rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Slide')">
        <div class="space-y-5">
            {{--
             | Two banners, because one image cannot be the right shape for both a wide
             | desktop shelf and a phone. A stored slide keeps each image it has unless
             | a new one is chosen.
            --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="__('Banner (desktop)')" name="image" :hint="__('1920 × 640')">
                    @if ($currentImage !== null)
                        <img
                            src="{{ $currentImage }}"
                            alt=""
                            width="480"
                            height="160"
                            decoding="async"
                            class="mb-3 w-full rounded-admin border border-line bg-canvas object-cover"
                        />
                    @endif

                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept="image/jpeg,image/png,image/webp"
                        @if ($errors->has('image')) aria-invalid="true" aria-describedby="image-error" @endif
                        class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Banner (mobile)')" name="image_mobile" :hint="__('1080 × 1080')">
                    @if ($currentMobile !== null)
                        <img
                            src="{{ $currentMobile }}"
                            alt=""
                            width="1080"
                            height="1080"
                            decoding="async"
                            class="mb-3 w-full max-w-[12rem] rounded-admin border border-line bg-canvas object-cover"
                        />
                    @endif

                    <input
                        type="file"
                        id="image_mobile"
                        name="image_mobile"
                        accept="image/jpeg,image/png,image/webp"
                        @if ($errors->has('image_mobile')) aria-invalid="true" aria-describedby="image_mobile-error" @endif
                        class="block w-full text-[13px] text-ink-soft file:mr-3 file:h-9 file:cursor-pointer file:rounded-admin file:border file:border-line-strong file:bg-surface file:px-3 file:text-[13px] file:font-semibold file:text-ink hover:file:border-ink-muted focus:outline-none"
                    />
                </x-admin.field>
            </div>

            <x-admin.field :label="__('Link')" name="link" :hint="__('Optional')">
                <x-admin.input
                    id="link"
                    name="link"
                    placeholder="/category/phones"
                    :value="old('link', $slider?->link)"
                    :invalid="$errors->has('link')"
                    aria-describedby="link-error"
                />
            </x-admin.field>

            <div class="grid gap-5 sm:grid-cols-2">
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

                <x-admin.field :label="__('Position')" name="position" :hint="__('Blank appends')">
                    <x-admin.input
                        id="position"
                        name="position"
                        type="number"
                        min="0"
                        step="1"
                        :value="old('position', $slider?->position)"
                        :invalid="$errors->has('position')"
                        aria-describedby="position-error"
                    />
                </x-admin.field>
            </div>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.sliders.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
