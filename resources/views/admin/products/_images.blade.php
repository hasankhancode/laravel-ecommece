@php
    $existing = $product?->images ?? collect();

    $imagesError = $errors->first('images') ?: $errors->first('images.*') ?: null;
@endphp

<x-admin.card :title="__('Photos')">
    {{--
     | One gallery holds what is stored and what is only picked so far. The whole grid
     | is the drop target, so a dropped file lands wherever the eye already is.
     --}}
    <ul
        data-photo-drop
        class="grid grid-cols-2 gap-4 rounded-admin transition-shadow sm:grid-cols-3 lg:grid-cols-4"
    >
        @foreach ($existing as $image)
            <li data-photo-tile class="relative">
                {{-- Disabled until the Delete button is pressed, so it only
                     travels with the form once the user has asked for it. --}}
                <input type="hidden" name="remove_images[]" value="{{ $image->id }}" data-photo-removal disabled />

                <img
                    src="{{ $image->thumbUrl() }}"
                    alt=""
                    width="400"
                    height="400"
                    loading="lazy"
                    decoding="async"
                    data-photo-image
                    class="aspect-square w-full rounded-admin border border-line bg-canvas object-cover"
                />

                <div class="mt-2 flex items-center gap-2">
                    <x-admin.button type="button" variant="quiet" size="sm" class="flex-1" data-photo-replace>{{ __('Replace') }}</x-admin.button>

                    <x-admin.button type="button" variant="quiet-danger" size="sm" class="flex-1" data-photo-delete>{{ __('Delete') }}</x-admin.button>

                    <input
                        type="file"
                        name="replace[{{ $image->id }}]"
                        accept="image/jpeg,image/png,image/webp"
                        data-photo-replacement
                        tabindex="-1"
                        aria-hidden="true"
                        class="hidden"
                    />
                </div>
            </li>
        @endforeach

        {{-- A picked photo is cloned from here, so it is the same tile as a stored one. --}}
        <template data-photo-template>
            <li data-photo-tile data-photo-new class="relative">
                <img
                    alt=""
                    width="400"
                    height="400"
                    data-photo-image
                    class="aspect-square w-full rounded-admin border border-accent bg-canvas object-cover"
                />

                <span class="label-micro absolute top-2 left-2 rounded-[3px] bg-accent px-1.5 py-1 text-white">{{ __('New') }}</span>

                <div class="mt-2 flex items-center gap-2">
                    <x-admin.button type="button" variant="quiet-danger" size="sm" class="flex-1" data-photo-remove>{{ __('Remove') }}</x-admin.button>
                </div>
            </li>
        </template>

        {{--
         | The tile is the picker: the native input lies over it at zero opacity, so the
         | field still works with script off, and there is no clipped one pixel box for
         | the browser to chase when the file dialog opens.
         --}}
        <li class="relative">
            <input
                type="file"
                id="images"
                name="images[]"
                multiple
                accept="image/jpeg,image/png,image/webp"
                data-image-input
                data-image-max="{{ \App\Models\Product::MAX_IMAGES }}"
                aria-label="{{ __('Add photos') }}"
                @if ($imagesError !== null) aria-invalid="true" aria-describedby="images-error" @endif
                class="peer absolute inset-0 size-full cursor-pointer rounded-admin opacity-0"
            />

            <span
                aria-hidden="true"
                class="flex aspect-square flex-col items-center justify-center gap-2 rounded-admin border border-dashed border-line-strong p-4 text-center text-ink-muted transition-colors peer-hover:border-accent peer-hover:bg-accent-soft peer-hover:text-accent-hover peer-focus-visible:border-accent peer-focus-visible:ring-2 peer-focus-visible:ring-accent"
            >
                <svg viewBox="0 0 24 24" fill="none" class="size-6">
                    <path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>

                <span class="text-[13px] font-semibold">{{ __('Add photos') }}</span>
            </span>
        </li>
    </ul>

    <p
        id="images-error"
        @if ($imagesError === null) hidden @endif
        class="mt-4 text-[13px] leading-relaxed text-danger"
    >{{ $imagesError }}</p>
</x-admin.card>
