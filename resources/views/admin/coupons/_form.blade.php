@php
    use App\Models\Coupon;

    $type = old('discount_type', $coupon?->discount_type ?? Coupon::DISCOUNT_PERCENTAGE);
    $selectedScope = old('scope', $coupon?->scope ?? Coupon::SCOPE_ALL);
    $selectedStatus = old('status', $coupon?->status ?? Coupon::STATUS_ACTIVE);

    $startsValue = old('starts_at', $coupon?->starts_at?->format('Y-m-d\TH:i'));
    $endsValue = old('ends_at', $coupon?->ends_at?->format('Y-m-d\TH:i'));

    // What the coupon already points at, so an edit reopens with its picks on show.
    $picked = [];

    if ($coupon !== null) {
        foreach ($coupon->products as $product) {
            $picked[] = ['type' => 'products', 'id' => $product->getKey(), 'label' => $product->name, 'name' => 'product_ids[]'];
        }

        foreach ($coupon->categories as $category) {
            $picked[] = ['type' => 'categories', 'id' => $category->getKey(), 'label' => $category->name, 'name' => 'category_ids[]'];
        }
    }
@endphp

<form method="POST" action="{{ $action }}" class="mx-auto max-w-[52rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Coupon')">
        <div class="space-y-5">
            <x-admin.field :label="__('Code')" name="code" :hint="__('Upper-cased, letters and numbers')">
                <div class="flex items-center gap-2" data-coupon-code-field>
                    <x-admin.input
                        id="code"
                        name="code"
                        class="min-w-0 flex-1 font-mono uppercase"
                        placeholder="SUMMER10"
                        data-coupon-code
                        :value="old('code', $coupon?->code)"
                        :invalid="$errors->has('code')"
                        aria-describedby="code-error"
                    />

                    {{-- The code is a thing to invent, so the field carries the tool that invents one. --}}
                    <button
                        type="button"
                        data-coupon-generate
                        aria-label="{{ __('Generate a random code') }}"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-admin border border-line-strong bg-surface text-ink transition-colors hover:border-ink-muted focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                    >
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-4">
                            <path d="M4 6.5h2.6l5.8 7H15M15 6.5h-2.6l-1.2 1.5M4 13.5h2.6l1.2-1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                            <path d="M13 4.4 15.6 6.5 13 8.6M13 11.4l2.6 2.1L13 15.6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>
                </div>
            </x-admin.field>

            <x-admin.field :label="__('Name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    placeholder="{{ __('Summer sale') }}"
                    :value="old('name', $coupon?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Description')" name="description" :hint="__('Optional')">
                <x-admin.textarea
                    id="description"
                    name="description"
                    rows="3"
                    :invalid="$errors->has('description')"
                    aria-describedby="description-error"
                >{{ old('description', $coupon?->description) }}</x-admin.textarea>
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Discount')">
        <div
            class="space-y-5"
            data-discount-fields
            data-type="{{ $type }}"
            data-percent-label="{{ __('Percentage') }}"
            data-amount-label="{{ __('Discount amount') }}"
            data-percent-hint="{{ __('1 to 100') }}"
            data-amount-hint="{{ __('Off the order total') }}"
        >
            <x-admin.field :label="__('Discount type')" name="discount_type">
                <x-admin.select
                    id="discount_type"
                    name="discount_type"
                    data-discount-type
                    :invalid="$errors->has('discount_type')"
                    aria-describedby="discount_type-error"
                >
                    <option value="flat" @selected($type === Coupon::DISCOUNT_FLAT)>{{ __('Flat') }}</option>
                    <option value="percentage" @selected($type === Coupon::DISCOUNT_PERCENTAGE)>{{ __('Percentage') }}</option>
                    <option value="free_delivery" @selected($type === Coupon::DISCOUNT_FREE_DELIVERY)>{{ __('Free delivery') }}</option>
                </x-admin.select>
            </x-admin.field>

            {{-- Only the fields the chosen type reads are shown; the rest are hidden and
                 cleared on save, so a flat coupon never carries a percentage cap. --}}
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="$type === Coupon::DISCOUNT_FLAT ? __('Discount amount') : __('Percentage')" name="discount_value" data-discount-field="value">
                    <x-admin.input
                        id="discount_value"
                        name="discount_value"
                        type="number"
                        step="0.01"
                        min="0"
                        :value="old('discount_value', $coupon?->discount_value)"
                        :invalid="$errors->has('discount_value')"
                        aria-describedby="discount_value-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Maximum discount')" name="max_discount" :hint="__('Optional')" data-discount-field="max">
                    <x-admin.input
                        id="max_discount"
                        name="max_discount"
                        type="number"
                        step="0.01"
                        min="0"
                        :value="old('max_discount', $coupon?->max_discount)"
                        :invalid="$errors->has('max_discount')"
                        aria-describedby="max_discount-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Minimum order value')" name="min_order_value" :hint="__('Optional')" data-discount-field="min">
                    <x-admin.input
                        id="min_order_value"
                        name="min_order_value"
                        type="number"
                        step="0.01"
                        min="0"
                        :value="old('min_order_value', $coupon?->min_order_value)"
                        :invalid="$errors->has('min_order_value')"
                        aria-describedby="min_order_value-error"
                    />
                </x-admin.field>
            </div>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Applies to')">
        <div
            class="space-y-5"
            data-coupon-scope
            data-product-label="{{ __('Choose products') }}"
            data-category-label="{{ __('Choose categories') }}"
        >
            <x-admin.field :label="__('Applies to')" name="scope">
                <x-admin.select id="scope" name="scope" data-scope-select :invalid="$errors->has('scope')" aria-describedby="scope-error">
                    <option value="all" @selected($selectedScope === Coupon::SCOPE_ALL)>{{ __('All products') }}</option>
                    <option value="products" @selected($selectedScope === Coupon::SCOPE_PRODUCTS)>{{ __('Specific products') }}</option>
                    <option value="categories" @selected($selectedScope === Coupon::SCOPE_CATEGORIES)>{{ __('Specific categories') }}</option>
                </x-admin.select>
            </x-admin.field>

            <div data-scope-picker @if ($selectedScope === Coupon::SCOPE_ALL) hidden @endif class="space-y-3">
                <div class="flex flex-wrap items-center gap-3">
                    <x-admin.button type="button" variant="secondary" size="sm" data-scope-open>{{ __('Choose products') }}</x-admin.button>

                    <span class="text-[13px] text-ink-muted" data-scope-count></span>
                </div>

                <ul data-scope-chips class="flex flex-wrap gap-2">
                    @foreach ($picked as $item)
                        <li
                            data-scope-chip-item
                            data-type="{{ $item['type'] }}"
                            data-id="{{ $item['id'] }}"
                            class="inline-flex items-center gap-1.5 rounded-admin border border-line bg-canvas py-1 pr-1 pl-2 text-[12px] text-ink-soft"
                        >
                            <span data-scope-chip-label>{{ $item['label'] }}</span>

                            <button type="button" data-scope-remove aria-label="{{ __('Remove') }}" class="inline-flex size-5 items-center justify-center rounded-admin text-ink-muted transition-colors hover:bg-danger-soft hover:text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none">
                                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5">
                                    <path d="M6.5 6.5l7 7M13.5 6.5l-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                </svg>
                            </button>

                            <input type="hidden" name="{{ $item['name'] }}" value="{{ $item['id'] }}" />
                        </li>
                    @endforeach
                </ul>

                <p id="product_ids-error" @if (! $errors->has('product_ids')) hidden @endif class="text-[13px] leading-relaxed text-danger">{{ $errors->first('product_ids') }}</p>
                <p id="category_ids-error" @if (! $errors->has('category_ids')) hidden @endif class="text-[13px] leading-relaxed text-danger">{{ $errors->first('category_ids') }}</p>
            </div>

            <template data-scope-chip>
                <li data-scope-chip-item class="inline-flex items-center gap-1.5 rounded-admin border border-line bg-canvas py-1 pr-1 pl-2 text-[12px] text-ink-soft">
                    <span data-scope-chip-label></span>

                    <button type="button" data-scope-remove aria-label="{{ __('Remove') }}" class="inline-flex size-5 items-center justify-center rounded-admin text-ink-muted transition-colors hover:bg-danger-soft hover:text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true" class="size-3.5">
                            <path d="M6.5 6.5l7 7M13.5 6.5l-7 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                        </svg>
                    </button>

                    <input type="hidden" value="" />
                </li>
            </template>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Limits and validity')">
        <div class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.field :label="__('Total usage limit')" name="usage_limit" :hint="__('Optional')">
                    <x-admin.input
                        id="usage_limit"
                        name="usage_limit"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('usage_limit', $coupon?->usage_limit)"
                        :invalid="$errors->has('usage_limit')"
                        aria-describedby="usage_limit-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Limit per customer')" name="per_user_limit" :hint="__('Optional')">
                    <x-admin.input
                        id="per_user_limit"
                        name="per_user_limit"
                        type="number"
                        min="1"
                        step="1"
                        :value="old('per_user_limit', $coupon?->per_user_limit)"
                        :invalid="$errors->has('per_user_limit')"
                        aria-describedby="per_user_limit-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Starts')" name="starts_at" :hint="__('Optional')">
                    <x-admin.input
                        id="starts_at"
                        name="starts_at"
                        type="datetime-local"
                        :value="$startsValue"
                        :invalid="$errors->has('starts_at')"
                        aria-describedby="starts_at-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Ends')" name="ends_at" :hint="__('Optional')">
                    <x-admin.input
                        id="ends_at"
                        name="ends_at"
                        type="datetime-local"
                        :value="$endsValue"
                        :invalid="$errors->has('ends_at')"
                        aria-describedby="ends_at-error"
                    />
                </x-admin.field>
            </div>

            <x-admin.field :label="__('Status')" name="status">
                <x-admin.select id="status" name="status" :invalid="$errors->has('status')" aria-describedby="status-error">
                    <option value="active" @selected($selectedStatus === Coupon::STATUS_ACTIVE)>{{ __('Active') }}</option>
                    <option value="inactive" @selected($selectedStatus === Coupon::STATUS_INACTIVE)>{{ __('Inactive') }}</option>
                </x-admin.select>
            </x-admin.field>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.coupons.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>

{{--
 | The scope picker's dialog lives outside the form on purpose: it holds a search field,
 | and a field inside a form turns Enter into a submit. It is opened from the form's
 | "Choose" button and writes the picks back as chips inside the form.
--}}
<dialog
    data-scope-dialog
    data-options-url="{{ route('admin.coupons.options') }}"
    aria-labelledby="scope-dialog-title"
    class="m-auto w-[min(34rem,calc(100vw-2rem))] rounded-admin border border-line bg-surface p-0 text-ink backdrop:bg-ink/40"
>
    <div class="border-b border-line px-4 py-3">
        <div class="flex items-center justify-between gap-3">
            <h2 id="scope-dialog-title" data-scope-title class="text-[15px] font-semibold tracking-[-0.01em] text-ink">{{ __('Choose products') }}</h2>

            <button type="button" data-scope-close class="rounded-admin px-2 py-1 text-[13px] font-semibold text-ink-soft transition-colors hover:bg-canvas hover:text-ink focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none">
                {{ __('Done') }}
            </button>
        </div>

        <div class="mt-3">
            <x-admin.input type="search" size="sm" data-scope-search :aria-label="__('Search')" placeholder="{{ __('Search') }}" />
        </div>
    </div>

    <div data-scope-results class="max-h-[24rem] space-y-1 overflow-y-auto p-3"></div>
</dialog>
