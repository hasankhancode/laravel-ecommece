@php
    $reposted = $errors->any();

    $selectedCategory = $reposted ? old('category_id') : $product?->category_id;
    $selectedDiscount = $reposted
        ? old('discount_type')
        : ($product?->discount_type ?? \App\Models\Product::DISCOUNT_NONE);

    $checked = fn (string $field, bool $default): bool => $reposted
        ? (bool) old($field)
        : (bool) ($product?->{$field} ?? $default);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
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
                    :value="old('name', $product?->name)"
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
                    :value="old('slug', $product?->slug)"
                    :invalid="$errors->has('slug')"
                    aria-describedby="slug-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('SKU')" name="sku">
                <x-admin.input
                    id="sku"
                    name="sku"
                    :value="old('sku', $product?->sku)"
                    :invalid="$errors->has('sku')"
                    aria-describedby="sku-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Category')" name="category_id">
                <x-admin.select
                    id="category_id"
                    name="category_id"
                    :invalid="$errors->has('category_id')"
                    aria-describedby="category_id-error"
                >
                    <option value="">{{ __('None') }}</option>

                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $selectedCategory === (string) $category->id)>
                            {{ str_repeat("\u{00A0}\u{00A0}\u{00A0}", $category->depth - 1) }}{{ $category->name }}
                        </option>
                    @endforeach
                </x-admin.select>
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Content')">
        <div class="space-y-5">
            <x-admin.field :label="__('Short description')" name="short_description">
                <x-admin.input
                    id="short_description"
                    name="short_description"
                    :value="old('short_description', $product?->short_description)"
                    :invalid="$errors->has('short_description')"
                    aria-describedby="short_description-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Description')" name="description">
                <x-admin.editor
                    id="description"
                    name="description"
                    :value="old('description', $product?->description)"
                    :placeholder="__('Write the description')"
                />
            </x-admin.field>

            <x-admin.field :label="__('Keywords')" name="keywords">
                <x-admin.input
                    id="keywords"
                    name="keywords"
                    data-keywords-source
                    data-remove-label="{{ __('Remove') }}"
                    placeholder="{{ __('headphones, audio, wireless') }}"
                    :value="old('keywords', $product?->keywords)"
                    :invalid="$errors->has('keywords')"
                    aria-describedby="keywords-error"
                />

                <div
                    data-keywords-editor
                    hidden
                    class="flex min-h-11 flex-wrap items-center gap-1.5 rounded-admin border border-line-strong bg-surface px-2 py-1.5 transition-colors focus-within:border-accent focus-within:ring-[3px] focus-within:ring-accent/20"
                >
                    <span data-keyword-chips class="contents"></span>

                    <input
                        type="text"
                        data-keyword-input
                        class="min-w-[12rem] flex-1 border-0 bg-transparent px-1 py-1 text-[15px] text-ink placeholder:text-ink-muted focus:outline-none"
                        placeholder="{{ __('Add a keyword') }}"
                        aria-label="{{ __('Add a keyword') }}"
                    />
                </div>
            </x-admin.field>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Pricing')">
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <x-admin.field :label="__('Original price')" name="original_price">
                <x-admin.input
                    id="original_price"
                    name="original_price"
                    type="number"
                    step="0.01"
                    min="0"
                    :value="old('original_price', $product?->original_price)"
                    :invalid="$errors->has('original_price')"
                    aria-describedby="original_price-error"
                />
            </x-admin.field>

            <x-admin.field :label="__('Discount type')" name="discount_type">
                <x-admin.select
                    id="discount_type"
                    name="discount_type"
                    :invalid="$errors->has('discount_type')"
                    aria-describedby="discount_type-error"
                >
                    <option value="none" @selected($selectedDiscount === 'none')>{{ __('None') }}</option>
                    <option value="percent" @selected($selectedDiscount === 'percent')>{{ __('Percent') }}</option>
                    <option value="amount" @selected($selectedDiscount === 'amount')>{{ __('Amount') }}</option>
                </x-admin.select>
            </x-admin.field>

            <x-admin.field :label="__('Discount value')" name="discount_value">
                <x-admin.input
                    id="discount_value"
                    name="discount_value"
                    type="number"
                    step="0.01"
                    min="0"
                    :value="old('discount_value', $product?->discount_value ?? '0')"
                    :invalid="$errors->has('discount_value')"
                    aria-describedby="discount_value-error"
                />
            </x-admin.field>

            {{-- The result of the three fields beside it, not another thing to fill in. --}}
            <div class="space-y-1.5">
                <span class="block text-[13px] font-medium text-ink">{{ __('Price') }}</span>

                <div class="flex h-11 items-center justify-between gap-2 rounded-admin border border-line bg-canvas px-3">
                    <span class="font-mono text-[15px] tabular-nums text-ink" data-price-output>{{ $product?->price ?? '0.00' }}</span>

                    <span data-price-badge hidden class="label-micro rounded-[3px] bg-accent-soft px-1.5 py-1 text-accent-hover"></span>
                </div>
            </div>
        </div>
    </x-admin.card>

    <x-admin.card :title="__('Availability')">
        <div class="-my-2.5 divide-y divide-line">
            <x-admin.checkbox layout="row" name="in_stock" id="in_stock" :label="__('In stock')" :checked="$checked('in_stock', true)" />
            <x-admin.checkbox layout="row" name="free_delivery" id="free_delivery" :label="__('Free delivery')" :checked="$checked('free_delivery', false)" />
            <x-admin.checkbox layout="row" name="published" id="published" :label="__('Published')" :checked="$checked('published', false)" />
        </div>
    </x-admin.card>

    @include('admin.products._images', ['product' => $product])

    @include('admin.products._variants', ['product' => $product])

    <div data-save-bar class="sticky bottom-0 z-10 flex flex-wrap items-center gap-3 border-t border-line bg-canvas py-4">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.products.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>

        <span data-dirty-note hidden class="label-micro ml-auto text-warning">{{ __('Unsaved changes') }}</span>
    </div>
</form>
