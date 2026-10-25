@php
    $whatsapp = $customer->whatsAppUrl();
@endphp

<x-layouts.admin :title="$customer->name">
    <div class="space-y-6">
        <x-admin.page-header :title="$customer->name">
            <x-slot:actions>
                <x-admin.button :href="'tel:'.$customer->phone" variant="secondary" size="sm">{{ __('Call') }}</x-admin.button>

                @if ($whatsapp !== null)
                    <x-admin.button :href="$whatsapp" variant="secondary" size="sm" target="_blank" rel="noopener">{{ __('WhatsApp') }}</x-admin.button>
                @endif

                <x-admin.button :href="route('admin.customers.index')" variant="quiet" size="sm">{{ __('All customers') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,24rem)_minmax(0,1fr)]">
            <div class="space-y-6">
                {{-- What the shop knows about the person, and what they are worth: the same
                     figures the list leads with, so the two agree. --}}
                <x-admin.card :title="__('Profile')">
                    <dl class="space-y-3">
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Phone') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums text-ink">{{ $customer->phone }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Customer since') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums text-ink">{{ $customer->created_at?->format('d M Y') }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Orders') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums text-ink">{{ $ordersCount }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Last order') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums text-ink">{{ $lastOrderAt?->format('d M Y') ?? __('Never') }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3 border-t border-line pt-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Lifetime spend') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums text-ink">{{ number_format($lifetimeSpend, 2, '.', '') }}</dd>
                        </div>

                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-[13px] text-ink-muted">{{ __('Outstanding due') }}</dt>
                            <dd class="font-mono text-[13px] tabular-nums {{ $outstandingDue > 0 ? 'text-danger' : 'text-ink' }}">{{ number_format($outstandingDue, 2, '.', '') }}</dd>
                        </div>
                    </dl>
                </x-admin.card>

                {{-- The console keeps no address book: the addresses are the ones this
                     customer's orders have already been delivered to. --}}
                @if ($addresses->isNotEmpty())
                    <x-admin.card :title="__('Addresses')">
                        <ul class="divide-y divide-line">
                            @foreach ($addresses as $address)
                                <li class="py-2.5 text-[13px] leading-relaxed text-ink-soft first:pt-0 last:pb-0">{{ $address }}</li>
                            @endforeach
                        </ul>
                    </x-admin.card>
                @endif
            </div>

            <div class="space-y-4">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink">{{ __('Orders') }}</h2>

                @if ($orders->isEmpty())
                    <x-admin.empty-state :title="__('No orders yet.')" />
                @else
                    {{-- No card wrapper: a table is a table on every page of the console. --}}
                    <x-admin.table :headers="[__('Invoice'), __('Placed'), __('Items'), __('Total'), __('Status'), __('Due')]">
                        @foreach ($orders as $order)
                            @php
                                $due = (float) $order->total - (float) $order->paid;
                            @endphp

                            <tr>
                                <x-admin.td numeric>
                                    @can('orders.update')
                                        <a
                                            href="{{ route('admin.orders.edit', $order) }}"
                                            class="font-medium text-accent transition-colors hover:text-accent-hover focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none"
                                        >
                                            #{{ $order->id }}
                                        </a>
                                    @else
                                        <span class="font-medium">#{{ $order->id }}</span>
                                    @endcan
                                </x-admin.td>

                                <x-admin.td>
                                    <span class="block font-mono text-[13px] tabular-nums text-ink">{{ $order->created_at->format('d M Y') }}</span>
                                    <span class="block font-mono text-[12px] tabular-nums text-ink-muted">{{ $order->created_at->format('H:i') }}</span>
                                </x-admin.td>

                                <x-admin.td numeric>{{ $order->items->count() }}</x-admin.td>

                                <x-admin.td numeric>
                                    <span class="text-ink">{{ $order->total }}</span>
                                </x-admin.td>

                                <x-admin.td>
                                    <x-admin.badge :variant="$order->status === \App\Models\Order::STATUS_NEW ? 'accent' : 'neutral'">
                                        {{ $order->statusLabel() }}
                                    </x-admin.badge>
                                </x-admin.td>

                                <x-admin.td numeric>
                                    <span class="{{ $due > 0 ? 'text-danger' : 'text-ink-muted' }}">{{ number_format($due, 2, '.', '') }}</span>
                                </x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>

                    {{ $orders->links('admin.pagination') }}
                @endif
            </div>
        </div>
    </div>
</x-layouts.admin>
