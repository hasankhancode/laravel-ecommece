@props([
    'index',
    'line' => [],
])

@php
    $lineId = $line['id'] ?? null;
    $productId = $line['product_id'] ?? null;
    $variantId = $line['variant_id'] ?? null;
    $variantName = $line['variant_name'] ?? null;
    $sku = $line['sku'] ?? null;
    $unitPrice = $line['unit_price'] ?? '0.00';
    $quantity = $line['quantity'] ?? 1;
    $total = $line['total'] ?? '0.00';

    $quantityName = 'items.'.$index.'.quantity';
    $quantityError = 'items-'.$index.'-quantity-error';
@endphp

{{--
 | One product on the order, as a table row. It carries the product and the variant; the
 | name, the sku and the price are read from the catalog when the order is saved, so they
 | are shown here and never taken from the form.
 |
 | The same markup is the browser's template, with the index left as `__INDEX__`, which is
 | why every value reads as null when the row is empty.
--}}
<tr data-order-line>
    <td class="px-2 py-3 sm:px-4 align-top">
        {{-- The line already on the order, when this row is one: a line whose product has
             since left the catalog is kept by what it wrote down, not by the product. --}}
        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $lineId }}" />

        <input type="hidden" name="items[{{ $index }}][product_id]" value="{{ $productId }}" />

        <input type="hidden" name="items[{{ $index }}][variant_id]" value="{{ $variantId }}" />

        <span class="block font-medium text-ink" data-line-name>{{ $line['name'] ?? null }}</span>

        <span class="block text-[12px] text-ink-soft" data-line-variant @if ($variantName === null) hidden @endif>{{ $variantName }}</span>

        <span class="block font-mono text-[12px] text-ink-muted" data-line-sku @if ($sku === null) hidden @endif>{{ $sku }}</span>

        @if ($productId === null && $lineId !== null)
            <span class="mt-1 block text-[12px] text-warning">{{ __('No longer in the catalog') }}</span>
        @endif

        {{-- The error lives under the row it is about, with the id the input points at. --}}
        <p id="{{ $quantityError }}" @if (! $errors->has($quantityName)) hidden @endif class="mt-1 text-[13px] leading-relaxed text-danger">
            {{ $errors->first($quantityName) }}
        </p>

        @if ($errors->has('items.'.$index.'.variant_id'))
            <p class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('items.'.$index.'.variant_id') }}</p>
        @endif
    </td>

    <td class="px-2 py-3 sm:px-4 text-right align-top">
        <label for="items-{{ $index }}-quantity" class="sr-only">{{ __('Quantity') }}</label>

        {{-- `w-full` comes from the input component, so a width set here loses to it. A
             minimum is what holds the box open when the column is squeezed: without one the
             field collapses to a sliver on a phone and the count cannot be read, let alone
             typed into. --}}
        <x-admin.input
            type="number"
            min="1"
            max="99"
            size="sm"
            class="min-w-16 text-right font-mono tabular-nums"
            data-line-quantity
            :value="$quantity"
            :name="'items['.$index.'][quantity]'"
            :id="'items-'.$index.'-quantity'"
            :invalid="$errors->has($quantityName)"
            :aria-describedby="$quantityError"
        />
    </td>

    <td class="hidden px-2 py-3 sm:px-4 text-right align-top font-mono text-[13px] tabular-nums text-ink-muted sm:table-cell" data-line-unit-price data-unit-price="{{ $unitPrice }}">
        {{ $unitPrice }}
    </td>

    <td class="px-2 py-3 sm:px-4 text-right align-top font-mono text-[15px] tabular-nums text-ink" data-line-total>
        {{ $total }}
    </td>

    <td class="px-2 py-3 sm:px-4 text-right align-top">
        <button
            type="button"
            data-line-remove
            aria-label="{{ __('Remove') }}"
            class="inline-flex size-8 items-center justify-center rounded-admin text-ink-muted transition-colors hover:bg-danger-soft hover:text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
        >
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                <path d="M6 6l8 8M14 6l-8 8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
            </svg>
        </button>
    </td>
</tr>
