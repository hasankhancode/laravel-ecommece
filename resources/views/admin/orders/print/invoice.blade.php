<x-layouts.print :title="__('Invoices')" page="A4" margin="10mm" :button="__('Print invoice')">
    @php
        $shopName = $shop->shopName();
        $shopLine = collect([$shop->contact_phone, $shop->contact_email])->filter()->join(' · ');
    @endphp

    <div class="print-invoices">
        @forelse ($orders as $order)
            @php
                $discount = (float) $order->subtotal + (float) $order->delivery_charge - (float) $order->total;
                $due = (float) $order->total - (float) $order->paid;
                $note = $order->printNote();
                $latest = $order->latestComment();
            @endphp

            {{-- One invoice; the printer lays two of these to an A4 sheet, split by a dashed
                 cut rule drawn between them. --}}
            <article class="invoice">
                <header class="flex items-start justify-between gap-[8mm] border-b border-ink pb-[3mm]">
                    <div>
                        @if (($logo = $shop->logoUrl()) !== null)
                            <img src="{{ $logo }}" alt="" class="mb-[1.5mm] max-h-[12mm] max-w-full w-auto" />
                        @else
                            {{-- The wordmark carries the name, so the name is not said twice. --}}
                            <p class="text-[15px] font-semibold text-ink">{{ $shopName }}</p>
                        @endif

                        @if (filled($shop->business_address))
                            <p class="text-ink-soft">{{ $shop->business_address }}</p>
                        @endif

                        @if ($shopLine !== '')
                            <p class="text-ink-soft">{{ $shopLine }}</p>
                        @endif
                    </div>

                    <div class="text-right">
                        <p class="text-[15px] font-semibold tracking-wide text-ink">{{ __('INVOICE') }}</p>
                        <p class="text-ink-soft">#{{ $order->id }}</p>
                        <p class="text-ink-soft">{{ $order->created_at->format('d M Y') }}</p>
                    </div>
                </header>

                <section class="mt-[3mm] flex items-start justify-between gap-[8mm]">
                    <div>
                        <p class="label-micro text-ink-muted">{{ __('Bill to') }}</p>
                        <p class="mt-[1mm] font-semibold text-ink">{{ $order->name }}</p>
                        <p class="text-ink-soft">{{ $order->phone }}</p>
                        <p class="max-w-[95mm] text-ink-soft">{{ $order->address }}</p>
                    </div>

                    <div class="text-right">
                        <p class="label-micro text-ink-muted">{{ __('Status') }}</p>
                        <p class="mt-[1mm] text-ink">{{ $order->statusLabel() }}</p>

                        {{-- Who is carrying it, and the number their own tracking reads by. --}}
                        @if ($order->shipment?->isBooked())
                            <p class="label-micro mt-[2mm] text-ink-muted">{{ __('Courier') }}</p>
                            <p class="mt-[1mm] text-ink">{{ $order->shipment->courier?->name }}</p>
                            <p class="font-mono tabular-nums text-ink">{{ $order->shipment->tracking_id }}</p>
                        @endif
                    </div>
                </section>

                <table class="mt-[3mm] w-full border-collapse text-[11px]">
                    <thead>
                        <tr class="border-b border-ink">
                            <th class="label-micro py-[1.5mm] text-left text-ink">{{ __('Item') }}</th>
                            <th class="label-micro py-[1.5mm] text-right text-ink">{{ __('Qty') }}</th>
                            <th class="label-micro py-[1.5mm] text-right text-ink">{{ __('Unit') }}</th>
                            <th class="label-micro py-[1.5mm] text-right text-ink">{{ __('Total') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($order->items as $item)
                            <tr class="border-b border-line">
                                <td class="py-[1.5mm] text-ink">
                                    {{ $item->name }}

                                    @if ($item->variant_name !== null)
                                        <span class="text-ink-muted">{{ $item->variant_name }}</span>
                                    @endif
                                </td>

                                <td class="py-[1.5mm] text-right tabular-nums text-ink">{{ $item->quantity }}</td>
                                <td class="py-[1.5mm] text-right font-mono tabular-nums text-ink">{{ $item->unit_price }}</td>
                                <td class="py-[1.5mm] text-right font-mono tabular-nums text-ink">{{ $item->total }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <section class="mt-[3mm] flex justify-end">
                    <dl class="w-[60mm] space-y-[1mm]">
                        <div class="flex justify-between gap-[4mm]">
                            <dt class="text-ink-soft">{{ __('Subtotal') }}</dt>
                            <dd class="font-mono tabular-nums text-ink">{{ $order->subtotal }}</dd>
                        </div>

                        <div class="flex justify-between gap-[4mm]">
                            <dt class="text-ink-soft">{{ __('Delivery') }}</dt>
                            <dd class="font-mono tabular-nums text-ink">{{ $order->delivery_charge }}</dd>
                        </div>

                        @if ($discount > 0)
                            <div class="flex justify-between gap-[4mm]">
                                <dt class="text-ink-soft">{{ __('Discount') }}</dt>
                                <dd class="font-mono tabular-nums text-ink">-{{ number_format($discount, 2, '.', '') }}</dd>
                            </div>
                        @endif

                        <div class="flex justify-between gap-[4mm] border-t border-ink pt-[1mm] font-semibold">
                            <dt class="text-ink">{{ __('Total') }}</dt>
                            <dd class="font-mono tabular-nums text-ink">{{ $order->total }}</dd>
                        </div>

                        <div class="flex justify-between gap-[4mm]">
                            <dt class="text-ink-soft">{{ __('Paid') }}</dt>
                            <dd class="font-mono tabular-nums text-ink">{{ $order->paid }}</dd>
                        </div>

                        <div class="flex justify-between gap-[4mm] font-semibold">
                            <dt class="text-ink">{{ __('Due') }}</dt>
                            <dd class="font-mono tabular-nums text-ink">{{ number_format($due, 2, '.', '') }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- The note: the field the order keeps, and the newest line of its log when
                     the two say different things. Both are the staff's own reading, and the
                     sheet travels with the parcel. --}}
                @if (filled($note))
                    <section class="mt-[3mm] border-t border-line pt-[2mm]">
                        <p class="label-micro text-ink-muted">{{ __('Note') }}</p>
                        <p class="mt-[1mm] max-w-[150mm] text-ink-soft">{{ $note }}</p>

                        @if ($latest !== null && $latest !== $note)
                            <p class="mt-[1mm] max-w-[150mm] text-ink-muted">{{ $latest }}</p>
                        @endif
                    </section>
                @endif
            </article>
        @empty
            <p class="p-[10mm] text-[13px] text-ink-muted">{{ __('No orders were chosen to print.') }}</p>
        @endforelse
    </div>
</x-layouts.print>
