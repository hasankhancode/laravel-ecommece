@php
    use App\Models\Order;
    use Illuminate\Support\Str;

    $tile = 'flex shrink-0 items-center justify-center overflow-hidden rounded-admin border border-line bg-canvas';
@endphp

<div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
    {{--
     | What just came in. This is the shop's activity rather than its takings, so a cancelled
     | order is on it: the list answers "what happened", not "what did we earn".
    --}}
    <x-admin.card :title="__('Recent orders')">
        <x-slot:actions>
            <x-admin.button :href="route('admin.orders.index')" variant="quiet" size="sm">{{ __('View all') }}</x-admin.button>
        </x-slot:actions>

        @if ($recentOrders->isEmpty())
            <p class="py-8 text-center text-[13px] text-ink-muted">{{ __('No orders have come in yet.') }}</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($recentOrders as $order)
                    @php
                        $item = $order->items->first();
                        $photo = $item?->product?->thumbnail();
                    @endphp

                    <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <span class="{{ $tile }} size-10">
                            @if ($photo !== null)
                                <img src="{{ $photo->thumbUrl() }}" alt="" width="80" height="80" loading="lazy" decoding="async" class="size-full object-cover" />
                            @else
                                <span class="block size-5 rounded-[2px] border border-dashed border-line-strong" aria-hidden="true"></span>
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13px] font-medium text-ink">
                                {{ $item?->name ?? __('Order #:id', ['id' => $order->getKey()]) }}
                            </span>

                            <span class="mt-0.5 block truncate text-[12px] text-ink-muted">
                                {{ $order->name }} · #{{ $order->getKey() }}
                            </span>
                        </span>

                        <span class="shrink-0 text-right">
                            <span class="block font-mono text-[13px] tabular-nums text-ink">{{ $order->total }}</span>

                            <span class="mt-1 block">
                                <x-admin.badge :variant="$order->status === Order::STATUS_NEW ? 'accent' : 'neutral'">{{ $order->statusLabel() }}</x-admin.badge>
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    {{-- What sold, and how much of it. Cancelled and returned orders are not sales. --}}
    <x-admin.card :title="__('Top selling products')">
        <x-slot:actions>
            <x-admin.button :href="route('admin.products.index')" variant="quiet" size="sm">{{ __('View all') }}</x-admin.button>
        </x-slot:actions>

        @if ($bestSellers === [])
            <p class="py-8 text-center text-[13px] text-ink-muted">{{ __('Nothing has sold in this range yet.') }}</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($bestSellers as $rank => $row)
                    @php
                        $photo = $row['product']->thumbnail();
                    @endphp

                    <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <span class="w-4 shrink-0 font-mono text-[12px] tabular-nums text-ink-muted">{{ $rank + 1 }}</span>

                        <span class="{{ $tile }} size-10">
                            @if ($photo !== null)
                                <img src="{{ $photo->thumbUrl() }}" alt="" width="80" height="80" loading="lazy" decoding="async" class="size-full object-cover" />
                            @else
                                <span class="block size-5 rounded-[2px] border border-dashed border-line-strong" aria-hidden="true"></span>
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-[13px] font-medium text-ink">{{ $row['product']->name }}</span>

                            <span class="mt-0.5 block truncate text-[12px] text-ink-muted">
                                {{ $row['product']->category?->name ?? __('No category') }}
                            </span>
                        </span>

                        <span class="shrink-0 text-right">
                            <span class="block font-mono text-[13px] tabular-nums text-ink">{{ $row['sold'] }}</span>

                            <span class="mt-0.5 block font-mono text-[12px] tabular-nums text-ink-muted">{{ $row['product']->price }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    {{--
     | Which parts of the shop are carrying it. The bar is each category's share of every
     | unit sold in the range, so a bar means the same thing on every row — including the
     | first, which is not automatically the full width.
    --}}
    <x-admin.card :title="__('Top categories')">
        <x-slot:actions>
            <x-admin.button :href="route('admin.categories.index')" variant="quiet" size="sm">{{ __('View all') }}</x-admin.button>
        </x-slot:actions>

        @if ($bestCategories === [])
            <p class="py-8 text-center text-[13px] text-ink-muted">{{ __('No category has sold anything in this range yet.') }}</p>
        @else
            <ul class="divide-y divide-line">
                @foreach ($bestCategories as $row)
                    @php
                        $icon = $row['category']->iconUrl();
                    @endphp

                    <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                        <span class="{{ $tile }} size-9">
                            @if ($icon !== null)
                                <img src="{{ $icon }}" alt="" width="72" height="72" loading="lazy" decoding="async" class="size-full object-cover" />
                            @else
                                <span class="font-mono text-[11px] font-semibold text-ink-muted">{{ Str::substr($row['category']->name, 0, 1) }}</span>
                            @endif
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-3">
                                <span class="truncate text-[13px] font-medium text-ink">{{ $row['category']->name }}</span>
                                <span class="shrink-0 font-mono text-[12px] tabular-nums text-ink-muted">{{ $row['sold'] }}</span>
                            </span>

                            <span class="mt-2 block h-1 overflow-hidden rounded-admin bg-canvas">
                                <span class="block h-full rounded-admin bg-accent" style="width: {{ number_format($row['share'], 1, '.', '') }}%"></span>
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>
</div>
