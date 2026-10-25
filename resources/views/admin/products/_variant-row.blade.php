@php
    $field = fn (string $name): string => "variants[{$index}][{$name}]";
    $path = fn (string $name): string => "variants.{$index}.{$name}";
@endphp

<div data-variant-row class="py-5 first:pt-0 last:pb-0">
    <input type="hidden" name="{{ $field('id') }}" value="{{ $row['id'] ?? '' }}" />

    <div class="mb-4 flex items-center justify-between gap-3">
        <span data-variant-number class="label-micro text-ink-muted">{{ __('Variant') }} {{ $number === null ? '' : str_pad((string) $number, 2, '0', STR_PAD_LEFT) }}</span>

        <x-admin.button type="button" variant="quiet-danger" size="sm" data-variant-remove>{{ __('Remove') }}</x-admin.button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-admin.field :label="__('Label')" :name="$path('name')">
            <x-admin.input
                :id="$path('name')"
                name="{{ $field('name') }}"
                :value="$row['name'] ?? ''"
                placeholder="{{ __('Red / M') }}"
                :invalid="$errors->has($path('name'))"
            />
        </x-admin.field>

        <x-admin.field :label="__('Options')" :name="$path('options')">
            <x-admin.input
                :id="$path('options')"
                name="{{ $field('options') }}"
                :value="$row['options'] ?? ''"
                placeholder="Size: M, Colour: Red"
                :invalid="$errors->has($path('options'))"
            />
        </x-admin.field>

        <x-admin.field :label="__('SKU')" :name="$path('sku')">
            <x-admin.input
                :id="$path('sku')"
                name="{{ $field('sku') }}"
                :value="$row['sku'] ?? ''"
                :invalid="$errors->has($path('sku'))"
            />
        </x-admin.field>

        <x-admin.field :label="__('Price')" :name="$path('price')">
            <x-admin.input
                :id="$path('price')"
                name="{{ $field('price') }}"
                type="number"
                step="0.01"
                min="0"
                :value="$row['price'] ?? ''"
                placeholder="{{ __('Same as product') }}"
                :invalid="$errors->has($path('price'))"
            />
        </x-admin.field>
    </div>

    <div class="mt-4">
        <x-admin.checkbox
            :id="'variant-'.$index.'-stock'"
            :name="$field('in_stock')"
            :label="__('In stock')"
            :value="1"
            :checked="(bool) ($row['in_stock'] ?? false)"
        />
    </div>
</div>
