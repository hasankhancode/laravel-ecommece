<x-admin.card :title="__('Customer')">
    <div class="space-y-5">
        <x-admin.field :label="__('Phone')" name="phone">
            <x-admin.input
                id="phone"
                name="phone"
                type="tel"
                inputmode="tel"
                autocomplete="off"
                data-customer-phone
                data-customer-lookup="{{ route('admin.customers.lookup') }}"
                placeholder="{{ __('01XXXXXXXXX') }}"
                :value="old('phone', $order?->phone)"
                :invalid="$errors->has('phone')"
                aria-describedby="phone-error"
                autofocus
            />
        </x-admin.field>

        {{--
         | What the console already knows about this number. The lookup fills it in when the
         | number changes, and the server fills the same block after a failed save.
         --}}
        <dl
            data-customer-known
            {{-- A history of none is not a fact worth a box: it appears once this number has
                 actually ordered before. --}}
            @if ($customer === null || $customer->orderCount() === 0) hidden @endif
            class="space-y-2 rounded-admin border border-line bg-canvas px-3 py-2.5"
        >
            <div class="flex items-baseline justify-between gap-3">
                <dt class="label-micro text-ink-muted">{{ __('Previous orders') }}</dt>
                <dd class="font-mono text-[13px] tabular-nums text-ink" data-customer-orders>{{ $customer?->orderCount() ?? 0 }}</dd>
            </div>

            <div class="flex items-baseline justify-between gap-3">
                <dt class="label-micro text-ink-muted">{{ __('Last order') }}</dt>
                <dd class="font-mono text-[13px] tabular-nums text-ink" data-customer-last>{{ $customer?->lastOrderAt()?->format('d M Y') }}</dd>
            </div>
        </dl>

        <x-admin.field :label="__('Name')" name="name">
            <x-admin.input
                id="name"
                name="name"
                data-customer-name
                placeholder="{{ __('Full name') }}"
                :value="old('name', $order?->name ?? $customer?->name)"
                :invalid="$errors->has('name')"
                aria-describedby="name-error"
            />
        </x-admin.field>

        <x-admin.field :label="__('Address')" name="address">
            <x-admin.textarea
                id="address"
                name="address"
                rows="3"
                data-customer-address
                placeholder="{{ __('House, road, area') }}"
                :invalid="$errors->has('address')"
                aria-describedby="address-error"
            >{{ old('address', $order?->address) }}</x-admin.textarea>

            {{--
             | The addresses this number has been delivered to before. No second control: the
             | field itself opens the list when it is clicked, and picking one writes it in and
             | closes it. The server renders the same markup after a failed save; the number's
             | lookup rebuilds it in place.
             --}}
            <div data-customer-addresses @if ($addresses->isEmpty()) hidden @endif>
                <div
                    data-address-panel
                    hidden
                    class="divide-y divide-line overflow-hidden rounded-admin border border-line bg-surface"
                >
                    @foreach ($addresses as $address)
                        <button
                            type="button"
                            data-address-suggestion="{{ $address }}"
                            class="block w-full px-3 py-2 text-left text-[13px] leading-relaxed text-ink-soft transition-colors hover:bg-accent-soft hover:text-ink focus-visible:bg-accent-soft focus-visible:outline-none"
                        >
                            {{ $address }}
                        </button>
                    @endforeach
                </div>
            </div>
        </x-admin.field>
    </div>
</x-admin.card>

