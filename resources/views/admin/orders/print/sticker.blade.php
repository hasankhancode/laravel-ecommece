<x-layouts.print :title="__('Stickers')" page="75mm 100mm" margin="0" :button="__('Print sticker')">
    @php
        $shopName = $shop->shopName();
        $shopLine = collect([$shop->contact_phone, $shop->contact_email])->filter()->join(' · ');
    @endphp

    <div class="print-stickers">
        @forelse ($orders as $order)
            @php
                $discount = (float) $order->subtotal + (float) $order->delivery_charge - (float) $order->total;
                $due = (float) $order->total - (float) $order->paid;
                $note = $order->printNote();
            @endphp

            {{-- One label, at the 75 by 100mm a courier's roll is cut to, so nothing is
                 scaled on the way to the printer. Every measurement here is tight: the demo's
                 own label carries a lot into that space, and the type is small because of it. --}}
            <article class="sticker text-ink">
                <header class="text-center">
                    @if (($logo = $shop->logoUrl()) !== null)
                        <img src="{{ $logo }}" alt="" class="mx-auto max-h-[9mm] max-w-full w-auto" />
                    @else
                        {{-- The wordmark carries the name, so the name is not said twice. --}}
                        <p class="text-[17px] leading-none font-bold tracking-[-0.01em]">{{ $shopName }}</p>
                    @endif

                    @if ($shopLine !== '')
                        <p class="mt-[1mm] text-[8px] leading-snug text-ink-soft">{{ $shopLine }}</p>
                    @endif

                    @if (($barcode = $barcodes[$order->getKey()] ?? null) !== null)
                        <div class="mt-[1mm] [&_svg]:block [&_svg]:h-[7.5mm] [&_svg]:w-full">{{ $barcode }}</div>
                    @endif
                </header>

                <section class="mt-[1.25mm] border border-dashed border-ink p-[1.5mm] text-[9px] leading-[1.3]">
                    <p><span class="font-semibold">{{ __('Name') }}:</span> {{ $order->name }}</p>
                    <p><span class="font-semibold">{{ __('Phone') }}:</span> {{ $order->phone }}</p>
                    <p><span class="font-semibold">{{ __('Address') }}:</span> {{ $order->address }}</p>

                    <p class="mt-[0.8mm] flex items-baseline justify-between gap-[2mm]">
                        <span><span class="font-semibold">{{ __('Invoice') }}:</span> {{ $order->id }}</span>
                        <span><span class="font-semibold">{{ __('Date') }}:</span> {{ $order->created_at->format('d/m/Y') }}</span>
                    </p>

                    {{-- What the courier's own paperwork reads: their name for this parcel, and
                         the number the customer quotes when they ring. --}}
                    @if ($order->shipment?->isBooked())
                        <p class="mt-[0.8mm] flex items-baseline justify-between gap-[2mm]">
                            <span><span class="font-semibold">{{ __('Courier') }}:</span> {{ $order->shipment->courier?->name }}</span>
                            <span class="font-mono tabular-nums">{{ $order->shipment->tracking_id }}</span>
                        </p>
                    @endif
                </section>

                {{-- What the courier collects: the money still owed on this order. --}}
                <section class="mt-[1.25mm] border border-ink text-center">
                    <p class="label-micro border-b border-ink py-[0.8mm]">{{ __('Total cash collection') }}</p>
                    <p class="py-[0.8mm] font-mono text-[13px] font-semibold tabular-nums">{{ number_format($due, 2, '.', '') }} Tk</p>
                </section>

                {{-- Fixed columns, so a row is one line whatever the product is called and the
                     label holds the same number of lines every time. --}}
                <table class="mt-[1.25mm] w-full table-fixed border-collapse text-[8px]">
                    <thead>
                        <tr class="border-b border-ink">
                            <th class="w-[44%] py-[0.7mm] text-left font-semibold">{{ __('Product') }}</th>
                            <th class="w-[20%] py-[0.7mm] text-right font-semibold">{{ __('Price') }}</th>
                            <th class="w-[10%] py-[0.7mm] text-right font-semibold">{{ __('Qty') }}</th>
                            <th class="w-[26%] py-[0.7mm] text-right font-semibold">{{ __('Total') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($order->items as $item)
                            <tr class="border-b border-line">
                                <td class="truncate py-[0.6mm]" title="{{ $item->name }}">
                                    {{ $item->name }}
                                </td>

                                <td class="py-[0.6mm] text-right font-mono tabular-nums">{{ $item->unit_price }}</td>
                                <td class="py-[0.6mm] text-right font-mono tabular-nums">{{ $item->quantity }}</td>
                                <td class="py-[0.6mm] text-right font-mono tabular-nums">{{ $item->total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <dl class="mt-[1mm] space-y-[0.5mm] text-[8px]">
                    <div class="flex justify-between gap-[2mm]">
                        <dt>{{ __('Subtotal') }}:</dt>
                        <dd class="font-mono tabular-nums">{{ $order->subtotal }} Tk</dd>
                    </div>

                    <div class="flex justify-between gap-[2mm]">
                        <dt>{{ __('Delivery') }}:</dt>
                        <dd class="font-mono tabular-nums">{{ $order->delivery_charge }} Tk</dd>
                    </div>

                    @if ($discount > 0)
                        <div class="flex justify-between gap-[2mm]">
                            <dt>{{ __('Discount') }}:</dt>
                            <dd class="font-mono tabular-nums">-{{ number_format($discount, 2, '.', '') }} Tk</dd>
                        </div>
                    @endif

                    <div class="flex justify-between gap-[2mm] font-semibold">
                        <dt>{{ __('Grand total') }}:</dt>
                        <dd class="font-mono tabular-nums">{{ $order->total }} Tk</dd>
                    </div>
                </dl>

                {{-- The note, cut at two lines: the label has a fixed height, and a note that
                     ran past it would push the sheet instead of fitting on it. --}}
                @if (filled($note))
                    <section class="mt-[1mm] border-t border-dashed border-ink pt-[1mm] text-[8px] leading-snug">
                        <p class="break-words">
                            <span class="font-semibold">{{ __('Note') }}:</span>
                            <span class="line-clamp-2">{{ $note }}</span>
                        </p>
                    </section>
                @endif

                <footer class="mt-[1.25mm] text-center text-[8px] leading-snug">
                    <p class="font-semibold">{{ __('Thanks for shopping with us!') }}</p>
                    <p>{{ __('** No replace after 3 days **') }}</p>
                </footer>
            </article>
        @empty
            <p class="p-[5mm] text-[12px] text-ink-muted">{{ __('No orders were chosen to print.') }}</p>
        @endforelse
    </div>
</x-layouts.print>
