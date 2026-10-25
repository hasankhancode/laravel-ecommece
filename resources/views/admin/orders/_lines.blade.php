@php
    $discountType = old('discount_type', $order?->discount_type ?? \App\Models\Order::DISCOUNT_NONE);
@endphp

<x-admin.card :title="__('Order details')" id="order-items">
    <x-slot:actions>
        <x-admin.button type="button" variant="secondary" size="sm" data-product-dialog-open>
            {{ __('Add product') }}
        </x-admin.button>
    </x-slot:actions>

    <div class="space-y-5">
        {{--
         | The lines as a table: one product per row, in the order it was added. The name,
         | the sku and the price are read from the catalog when the order is saved, so they
         | are shown here and never taken from the form. The quantity sits on the row's own
         | product, because the count and the thing being counted are one thought.
        --}}
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[13px]">
                <thead>
                    <tr>
                        <th scope="col" class="label-micro border-b border-line px-2 py-3 sm:px-4 text-left whitespace-nowrap text-ink-muted">{{ __('Product') }}</th>
                        <th scope="col" class="label-micro border-b border-line px-2 py-3 sm:px-4 text-right whitespace-nowrap text-ink-muted">{{ __('Qty') }}</th>
                        <th scope="col" class="label-micro hidden border-b border-line px-2 py-3 sm:px-4 text-right whitespace-nowrap text-ink-muted sm:table-cell">{{ __('Unit price') }}</th>
                        <th scope="col" class="label-micro border-b border-line px-2 py-3 sm:px-4 text-right whitespace-nowrap text-ink-muted">{{ __('Total') }}</th>
                        <th scope="col" class="border-b border-line px-2 py-3 sm:px-4 text-right"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>

                <tbody
                    data-order-lines
                    data-next-index="{{ count($lines) }}"
                    data-added-label="{{ __(':name is on the order, quantity :quantity.') }}"
                    data-increased-label="{{ __(':name now stands at :quantity.') }}"
                    data-added-word="{{ __('Added') }}"
                    data-increased-word="{{ __('Quantity') }}"
                    class="divide-y divide-line [&>tr:hover]:bg-canvas"
                >
                    @foreach ($lines as $index => $line)
                        @include('admin.orders._line-row', ['index' => $index, 'line' => $line])
                    @endforeach
                </tbody>

                {{-- The row the browser clones when the order gains a product. A template is a
                     script-supporting child of a table, so it sits here and its row parses as
                     a row, not as loose markup. --}}
                <template data-line-template>
                    @include('admin.orders._line-row', ['index' => '__INDEX__', 'line' => []])
                </template>
            </table>
        </div>

        <p data-lines-empty @if ($lines !== []) hidden @endif class="text-[13px] text-ink-muted">
            {{ __('No items yet. Add a product to the order.') }}
        </p>

        {{--
         | The money: the two costs the staff enter, and the two the order works out. A
         | derived value ends its row, and the server works every number out again on save.
        --}}
        <dl class="divide-y divide-line border-t border-line">
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-[13px] text-ink-soft">{{ __('Subtotal') }}</dt>
                <dd data-total-subtotal class="font-mono text-[13px] tabular-nums text-ink">0.00</dd>
            </div>

            <div class="flex items-start justify-between gap-4 py-3">
                <dt class="pt-2">
                    <label for="delivery_charge" class="text-[13px] text-ink-soft">{{ __('Delivery charge') }}</label>
                </dt>

                <dd class="w-40">
                    <x-admin.input
                        id="delivery_charge"
                        name="delivery_charge"
                        type="number"
                        step="0.01"
                        min="0"
                        size="sm"
                        data-order-delivery
                        class="text-right font-mono tabular-nums"
                        :value="old('delivery_charge', $order?->delivery_charge ?? '0')"
                        :invalid="$errors->has('delivery_charge')"
                        aria-describedby="delivery_charge-error"
                    />

                    <p id="delivery_charge-error" @if (! $errors->has('delivery_charge')) hidden @endif class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('delivery_charge') }}</p>
                </dd>
            </div>

            <div class="flex items-start justify-between gap-4 py-3">
                <dt class="pt-2">
                    <label for="discount_value" class="text-[13px] text-ink-soft">{{ __('Discount') }}</label>
                </dt>

                <dd class="w-56">
                    <div class="grid grid-cols-[minmax(0,1fr)_7rem] gap-2">
                        <x-admin.select
                            id="discount_type"
                            name="discount_type"
                            size="sm"
                            data-order-discount-type
                            :aria-label="__('Discount type')"
                            :invalid="$errors->has('discount_type')"
                            aria-describedby="discount_type-error"
                        >
                            @foreach ($discountTypes as $discountTypeOption)
                                <option value="{{ $discountTypeOption }}" @selected($discountType === $discountTypeOption)>
                                    {{ \Illuminate\Support\Str::headline($discountTypeOption) }}
                                </option>
                            @endforeach
                        </x-admin.select>

                        <span class="relative block">
                            <x-admin.input
                                id="discount_value"
                                name="discount_value"
                                type="number"
                                step="0.01"
                                min="0"
                                size="sm"
                                data-order-discount-value
                                class="pr-7 text-right font-mono tabular-nums"
                                :value="old('discount_value', $order?->discount_value ?? '0')"
                                :invalid="$errors->has('discount_value')"
                                aria-describedby="discount_value-error"
                            />

                            {{-- The unit belongs to the type: a percentage says % or it says
                                 nothing, and an amount has no unit to say. --}}
                            <span
                                data-discount-suffix
                                @if ($discountType !== \App\Models\Order::DISCOUNT_PERCENT) hidden @endif
                                class="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-[12px] font-medium text-ink-muted"
                                aria-hidden="true"
                            >%</span>
                        </span>
                    </div>

                    {{-- What the percentage actually takes off, in money. --}}
                    <p data-discount-note hidden class="mt-1 text-right font-mono text-[12px] tabular-nums text-ink-muted"></p>

                    <p id="discount_type-error" @if (! $errors->has('discount_type')) hidden @endif class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('discount_type') }}</p>
                    <p id="discount_value-error" @if (! $errors->has('discount_value')) hidden @endif class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('discount_value') }}</p>
                </dd>
            </div>

            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-[15px] font-semibold text-ink">{{ __('Total') }}</dt>
                <dd data-total-total class="font-mono text-[15px] font-semibold tabular-nums text-ink">0.00</dd>
            </div>

            <div class="flex items-start justify-between gap-4 py-3">
                <dt class="pt-2">
                    <label for="paid" class="text-[13px] text-ink-soft">{{ __('Paid') }}</label>
                </dt>

                <dd class="w-40">
                    <x-admin.input
                        id="paid"
                        name="paid"
                        type="number"
                        step="0.01"
                        min="0"
                        size="sm"
                        class="text-right font-mono tabular-nums"
                        :value="old('paid', $order?->paid ?? '0')"
                        :invalid="$errors->has('paid')"
                        aria-describedby="paid-error"
                    />

                    <p id="paid-error" @if (! $errors->has('paid')) hidden @endif class="mt-1 text-[13px] leading-relaxed text-danger">{{ $errors->first('paid') }}</p>
                </dd>
            </div>

            {{-- What is still owed: the total less what has been paid, worked out here and
                 again on the server. It is the last number on the order, so it is the last
                 row, and it turns red the moment anything is outstanding. --}}
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-[15px] font-semibold text-ink">{{ __('Due') }}</dt>
                <dd data-total-due class="font-mono text-[15px] font-semibold tabular-nums text-ink">0.00</dd>
            </div>
        </dl>
    </div>

    {{--
     | What just happened to the order, said where the user is looking: a product is added
     | or its count grows, and the row already shows the new number. One toast at a time,
     | and it is the announcement as well as the notice — a second hidden region would say
     | the same thing twice.
    --}}
    <div
        data-order-toast
        role="status"
        aria-atomic="true"
        hidden
        class="fixed top-20 right-4 z-20 flex max-w-[20rem] items-start gap-3 rounded-admin border border-line bg-surface px-4 py-3 opacity-0 transition-opacity duration-150 motion-reduce:transition-none lg:right-8"
    >
        <span class="min-w-0">
            <span data-order-toast-word class="label-micro block text-accent-hover"></span>
            <span data-order-toast-text class="mt-1.5 block text-[13px] leading-relaxed text-ink"></span>
        </span>
    </div>
</x-admin.card>
