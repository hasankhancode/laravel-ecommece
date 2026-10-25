@php
    use App\Models\Order;
    use App\Models\OrderShipment;

    $booked = $shipment?->isBooked() ?? false;
    $failed = $shipment !== null && ! $booked;
    $current = old('courier_id', $shipment?->courier_id);
    $status = old('status', $order?->status ?? Order::STATUS_NEW);
    $pathao = $couriers->first(fn ($courier) => $courier->isPathao());
@endphp

{{--
 | The courier, once somebody is going to carry the parcel. Appearing only on Confirmed is
 | not a preference: a field the form does not show cannot be required, and an order that is
 | not confirmed has nobody to book with.
--}}
<div
    data-courier-block
    data-cities-url="{{ route('admin.couriers.pathao.cities') }}"
    data-zones-url="{{ route('admin.couriers.pathao.zones', ['city' => '__CITY__']) }}"
    data-areas-url="{{ route('admin.couriers.pathao.areas', ['zone' => '__ZONE__']) }}"
    @unless (in_array($status, [Order::STATUS_CONFIRMED, Order::STATUS_SHIPPED], true)) hidden @endunless
    class="space-y-5 border-t border-line pt-5"
>
    @if ($booked)
        <div class="rounded-admin border border-line bg-canvas px-3 py-2.5">
            <span class="label-micro text-ink-muted">{{ __('Courier') }}</span>

            <p class="mt-1 flex flex-wrap items-center gap-2 text-[13px] text-ink">
                @if ($shipment->courier?->logoUrl() !== null)
                    <img
                        src="{{ $shipment->courier->logoUrl() }}"
                        alt="{{ $shipment->courier->name }}"
                        width="48"
                        height="24"
                        class="h-5 w-auto max-w-16 rounded-admin bg-surface object-contain"
                    />
                @else
                    <span class="font-medium">{{ $shipment->courier?->name }}</span>
                @endif

                <span class="font-mono tabular-nums text-ink-soft">{{ $shipment->tracking_id ?? '—' }}</span>
            </p>

            {{-- The record here can be let go; the parcel there is a separate thing, and the
                 step that says so is the point of it. --}}
            <details data-dropdown class="relative mt-2">
                <summary class="inline-flex cursor-pointer list-none items-center rounded-admin text-[12px] font-semibold text-danger transition-colors hover:underline focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                    {{ __('Remove courier record') }}
                </summary>

                <div class="absolute left-0 z-50 mt-2 w-72 rounded-admin border border-line bg-surface p-4 text-left shadow-card">
                    <p class="text-[13px] leading-relaxed text-ink-soft">
                        {{ __('Remove this order\'s courier record? The parcel at the courier is not cancelled — cancel it there first if it exists. Afterwards the order can be booked again, with this courier or another.') }}
                    </p>

                    <div class="mt-3 flex justify-end">
                        <x-admin.button type="submit" variant="danger" size="sm" form="shipment-remove">
                            {{ __('Remove') }}
                        </x-admin.button>
                    </div>
                </div>
            </details>
        </div>
    @else
        @if ($failed)
            <div class="rounded-admin border border-danger/30 bg-danger-soft px-3 py-3">
                <p class="text-[13px] font-medium text-danger">{{ __('Courier entry not made — action required') }}</p>

                <p class="mt-1 text-[12px] leading-relaxed text-ink-soft">
                    {{ $shipment->courier?->name }} — {{ $shipment->last_error ?? __('The courier did not answer.') }}
                </p>

                {{-- Two ways out, and both of them end the red row: ask the courier again, or
                     write down the id its own paperwork gave. --}}
                <div class="mt-3 flex flex-wrap items-end gap-3">
                    @if ($shipment->state === OrderShipment::STATE_UNKNOWN)
                        <x-admin.checkbox
                            :label="__('I checked the courier panel: there is no parcel')"
                            name="checked"
                            id="shipment_checked"
                            form="shipment-retry"
                            :checked="old('checked') !== null"
                        />
                    @endif

                    <x-admin.button type="submit" form="shipment-retry" size="sm">{{ __('Retry') }}</x-admin.button>

                    <x-admin.field :label="__('Or add the tracking id by hand')" name="shipment_tracking_id">
                        <x-admin.input
                            id="shipment_tracking_id"
                            name="tracking_id"
                            form="shipment-tracking"
                            class="h-8 font-mono"
                            :value="old('tracking_id')"
                        />
                    </x-admin.field>

                    <x-admin.button type="submit" form="shipment-tracking" variant="secondary" size="sm">
                        {{ __('Save id') }}
                    </x-admin.button>
                </div>
            </div>
        @endif

        <x-admin.field :label="__('Courier')" name="courier_id">
            <x-admin.select
                id="courier_id"
                name="courier_id"
                data-courier-select
                :invalid="$errors->has('courier_id')"
                aria-describedby="courier_id-error"
            >
                <option value="">{{ __('Pick a courier') }}</option>

                @foreach ($couriers as $courier)
                    <option
                        value="{{ $courier->getKey() }}"
                        data-driver="{{ $courier->driver }}"
                        @selected((int) $current === $courier->getKey())
                    >
                        {{ $courier->name }}
                    </option>
                @endforeach
            </x-admin.select>
        </x-admin.field>

        {{--
         | Pathao's own address lists. City and zone decide where the parcel goes and the
         | courier refuses it without both; area is optional. The lists are loaded one after
         | the other, and a change of parent clears what came before it.
        --}}
        @if ($pathao !== null)
            <div data-pathao-fields class="space-y-5" hidden>
                <x-admin.field :label="__('City')" name="recipient_city">
                    <x-admin.select
                        id="recipient_city"
                        name="recipient_city"
                        data-city
                        data-search="always"
                        data-placeholder="{{ __('Search a city') }}"
                        data-selected="{{ old('recipient_city') }}"
                        aria-describedby="recipient_city-error"
                    >
                        <option value="">{{ __('Search a city') }}</option>
                    </x-admin.select>
                </x-admin.field>

                <x-admin.field :label="__('Zone')" name="recipient_zone">
                    <x-admin.select
                        id="recipient_zone"
                        name="recipient_zone"
                        data-zone
                        data-search="always"
                        data-placeholder="{{ __('Search a zone') }}"
                        data-selected="{{ old('recipient_zone') }}"
                        aria-describedby="recipient_zone-error"
                    >
                        <option value="">{{ __('Pick a city first') }}</option>
                    </x-admin.select>
                </x-admin.field>

                <x-admin.field :label="__('Area')" name="recipient_area" :hint="__('Optional')">
                    <x-admin.select
                        id="recipient_area"
                        name="recipient_area"
                        data-area
                        data-search="always"
                        data-placeholder="{{ __('Search an area') }}"
                        data-selected="{{ old('recipient_area') }}"
                        aria-describedby="recipient_area-error"
                    >
                        <option value="">{{ __('Pick a zone first') }}</option>
                    </x-admin.select>
                </x-admin.field>

                <p data-courier-note hidden class="text-[13px] leading-relaxed text-danger"></p>
            </div>
        @endif

        {{-- A courier the shop books by hand takes no request: the tracking id is whatever
             the courier's own paperwork already says. --}}
        <div data-manual-fields class="space-y-5" hidden>
            <x-admin.field :label="__('Tracking id')" name="tracking_id" :hint="__('Optional')">
                <x-admin.input
                    id="tracking_id"
                    name="tracking_id"
                    class="font-mono"
                    placeholder="{{ __('What the courier gave you') }}"
                    :value="old('tracking_id', $shipment?->tracking_id)"
                    :invalid="$errors->has('tracking_id')"
                    aria-describedby="tracking_id-error"
                />
            </x-admin.field>
        </div>
    @endif
</div>
