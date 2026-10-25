@php
    $rows = old('variants');

    if ($rows === null) {
        $rows = ($product?->variants ?? collect())
            ->map(fn ($variant): array => [
                'id' => $variant->getKey(),
                'name' => $variant->name,
                'options' => $variant->optionsText(),
                'sku' => $variant->sku,
                'price' => $variant->price,
                'in_stock' => $variant->in_stock,
            ])
            ->all();
    }

@endphp

<x-admin.card :title="__('Variants')">
    {{-- A ruled list, not a stack of boxes: each row is one variant, in order. --}}
    <div
        data-variant-rows
        data-variant-word="{{ __('Variant') }}"
        data-next-index="{{ count($rows) }}"
        class="divide-y divide-line"
    >
        @foreach ($rows as $index => $row)
            @include('admin.products._variant-row', ['index' => $index, 'row' => $row, 'number' => $index + 1])
        @endforeach
    </div>

    <template data-variant-template>
        @include('admin.products._variant-row', ['index' => '__INDEX__', 'row' => [], 'number' => null])
    </template>

    <div class="mt-5">
        <x-admin.button type="button" variant="secondary" size="sm" data-variant-add>{{ __('Add variant') }}</x-admin.button>
    </div>
</x-admin.card>
