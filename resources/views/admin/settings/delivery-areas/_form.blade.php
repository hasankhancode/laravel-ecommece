@php
    $selectedStatus = old('status', $area?->status ?? \App\Models\DeliveryArea::STATUS_ACTIVE);
@endphp

<form method="POST" action="{{ $action }}" class="mx-auto max-w-[46rem] space-y-6">
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-admin.card :title="__('Delivery charge')">
        <div class="space-y-5">
            <x-admin.field :label="__('Area name')" name="name">
                <x-admin.input
                    id="name"
                    name="name"
                    placeholder="{{ __('Inside Dhaka') }}"
                    :value="old('name', $area?->name)"
                    :invalid="$errors->has('name')"
                    aria-describedby="name-error"
                    autofocus
                />
            </x-admin.field>

            <div class="grid gap-5 sm:grid-cols-2">
                {{-- The ৳ sits in the label, not the value: the console prints bare numbers. --}}
                <x-admin.field :label="__('Delivery charge (৳)')" name="charge">
                    <x-admin.input
                        id="charge"
                        name="charge"
                        type="number"
                        step="0.01"
                        min="0"
                        :value="old('charge', $area?->charge)"
                        :invalid="$errors->has('charge')"
                        aria-describedby="charge-error"
                    />
                </x-admin.field>

                <x-admin.field :label="__('Sort order')" name="sort_order" :hint="__('Lower shows first')">
                    <x-admin.input
                        id="sort_order"
                        name="sort_order"
                        type="number"
                        step="1"
                        min="0"
                        :value="old('sort_order', $area?->sort_order ?? 0)"
                        :invalid="$errors->has('sort_order')"
                        aria-describedby="sort_order-error"
                    />
                </x-admin.field>
            </div>

            <x-admin.field :label="__('Description')" name="description" :hint="__('Optional')">
                <x-admin.textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="{{ __('Delivered in 2 to 3 days') }}"
                    :invalid="$errors->has('description')"
                    aria-describedby="description-error"
                >{{ old('description', $area?->description) }}</x-admin.textarea>
            </x-admin.field>

            <x-admin.field :label="__('Status')" name="status">
                <x-admin.select id="status" name="status" :invalid="$errors->has('status')" aria-describedby="status-error">
                    <option value="active" @selected($selectedStatus === 'active')>{{ __('Active') }}</option>
                    <option value="inactive" @selected($selectedStatus === 'inactive')>{{ __('Inactive') }}</option>
                </x-admin.select>
            </x-admin.field>
        </div>
    </x-admin.card>

    <div class="flex items-center gap-2">
        <x-admin.button type="submit">{{ $submitLabel }}</x-admin.button>
        <x-admin.button :href="route('admin.settings.delivery-areas.index')" variant="quiet">{{ __('Cancel') }}</x-admin.button>
    </div>
</form>
