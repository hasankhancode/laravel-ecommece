@php
    use Illuminate\Support\HtmlString;

    $byKey = collect($cards)->keyBy('key');
    $total = collect($chart['slices'])->sum('value');

    // A micro label is set in the mono face, and the taka sign is not in that stack, so the
    // symbol is set in the sans face by the `taka` utility wherever it appears in one.
    $taka = fn (string $label): HtmlString => new HtmlString(e($label).' (<span class="taka">৳</span>)');
@endphp

{{--
 | What the two charts draw, written into the page rather than fetched. The range picker
 | reloads the page, so an endpoint would be a second request for data this response
 | already carried — and a second chance for a chart to disagree with the cards above it.
 | The flags escape the angle brackets that would close the tag early.
--}}
<script type="application/json" data-dashboard-payload>{!! json_encode([
    'from' => $from,
    'to' => $to,
    'days' => $days,
    'series' => $chart['series'],
    'slices' => $chart['slices'],
    'labels' => $chart['labels'],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

<div class="grid gap-6 xl:grid-cols-3">
    {{--
     | Takings and activity on one picture, on two axes: a shop's money and its order count
     | are different magnitudes, and a single axis would flatten one of them to the floor.
    --}}
    <x-admin.card :title="__('Revenue and orders')" class="xl:col-span-2">
        <x-slot:actions>
            <span class="flex flex-wrap items-center gap-4 text-[12px] text-ink-soft">
                <span class="flex items-center gap-2">
                    <span class="block w-4 border-t-2 border-accent" aria-hidden="true"></span>
                    {!! $taka(__('Revenue')) !!}
                </span>

                <span class="flex items-center gap-2">
                    <span class="block w-4 border-t-2 border-dashed border-ink-soft" aria-hidden="true"></span>
                    {{ __('Orders') }}
                </span>
            </span>
        </x-slot:actions>

        @if ($total === 0)
            <div class="flex h-[18rem] items-center justify-center">
                <p class="text-[13px] text-ink-muted">{{ __('No orders in this range to plot.') }}</p>
            </div>
        @else
            {{--
             | The canvas fills a box that is already its own height, so nothing on the page
             | moves when the chart lands. Over it sits the range's own totals, which is what
             | a reader sees while the script loads and what they keep if it never does.
            --}}
            <div class="relative h-[18rem]">
                <canvas
                    data-chart-revenue
                    role="img"
                    aria-label="{{ __('Revenue and orders for each day from :from to :to. The figures are in the table that follows.', ['from' => $from, 'to' => $to]) }}"
                ></canvas>

                <p data-chart-cover class="absolute inset-0 flex flex-col items-center justify-center gap-1 bg-surface text-[13px] text-ink-muted">
                    <span>{!! $taka(__('Revenue')) !!} <span class="font-mono tabular-nums text-ink">{{ $byKey['revenue']['value'] }}</span></span>
                    <span>{{ __('Orders') }} <span class="font-mono tabular-nums text-ink">{{ $byKey['orders']['value'] }}</span></span>
                </p>
            </div>

            {{-- The numbers the picture is made of, for a reader who cannot see it. --}}
            <div class="sr-only">
                <table>
                    <caption>{{ __('Revenue and orders, :from to :to', ['from' => $from, 'to' => $to]) }}</caption>

                    <thead>
                        <tr>
                            <th scope="col">{{ __('Day') }}</th>
                            <th scope="col">{{ __('Revenue') }}</th>
                            <th scope="col">{{ __('Orders') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($chart['series']['labels'] as $index => $day)
                            <tr>
                                <th scope="row">{{ $day }}</th>
                                <td>{{ number_format($chart['series']['revenue'][$index] / 100, 2, '.', '') }}</td>
                                <td>{{ $chart['series']['orders'][$index] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>

    <x-admin.card :title="__('Orders by status')">
        @if ($total === 0)
            <div class="flex h-[13rem] items-center justify-center">
                <p class="text-[13px] text-ink-muted">{{ __('No orders in this range yet.') }}</p>
            </div>
        @else
            <div class="relative h-[13rem]">
                <canvas
                    data-chart-status
                    role="img"
                    aria-label="{{ __('Orders by status, :from to :to. Each state and its share are listed beneath.', ['from' => $from, 'to' => $to]) }}"
                ></canvas>

                {{-- The total in the middle: the same number the Total orders card carries. --}}
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                    <span class="font-mono text-[24px] leading-none font-semibold tabular-nums text-ink">{{ $total }}</span>
                    <span class="label-micro mt-1 text-ink-muted">{{ trans_choice('order|orders', $total) }}</span>
                </div>
            </div>

            {{--
             | The legend is text, not a second canvas: it carries each state's count and
             | share, it is readable by a screen reader, and it cannot drift from the ring
             | because both are painted from the same tokens.
            --}}
            <ul class="mt-5 space-y-2">
                @foreach ($chart['slices'] as $slice)
                    <li class="flex items-center gap-3 text-[13px]">
                        <span class="block size-2.5 shrink-0 rounded-[2px]" style="background: var({{ $slice['token'] }})" aria-hidden="true"></span>

                        <span class="min-w-0 flex-1 truncate text-ink-soft">{{ $slice['label'] }}</span>

                        <span class="font-mono tabular-nums text-ink">{{ $slice['value'] }}</span>

                        <span class="w-12 text-right font-mono text-[12px] tabular-nums text-ink-muted">{{ number_format($slice['value'] / $total * 100, 1).'%' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>
</div>
