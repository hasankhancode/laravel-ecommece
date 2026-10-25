<x-layouts.admin :title="__('Customers')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Customers')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.customers.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        placeholder="{{ __('Name or 01XXXXXXXXX') }}"
                        :aria-label="__('Search customers')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($customers->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No customers match this search.') : __('No customers yet.')"
                :description="$search === '' ? __('Customers appear here the first time an order is taken for their number.') : null"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.customers.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                {{-- One row is one person, and the numbers beside the name are the reason to
                     look: what they have spent, what they still owe, and when they last came
                     back. Every figure is counted over every order they have placed. --}}
                <x-admin.table :headers="[__('Customer'), __('Orders'), __('Spend'), __('Due'), __('Last order'), __('Actions')]">
                    @foreach ($customers as $customer)
                        @php
                            $due = (float) $customer->outstanding_due;
                        @endphp

                        <tr>
                            <x-admin.td>
                                <span class="block font-medium text-ink">{{ $customer->name }}</span>

                                <span class="mt-0.5 block font-mono text-[12px] tabular-nums text-ink-muted">{{ $customer->phone }}</span>
                            </x-admin.td>

                            <x-admin.td numeric>{{ $customer->orders_count }}</x-admin.td>

                            <x-admin.td numeric>
                                <span class="text-ink">{{ number_format((float) $customer->lifetime_spend, 2, '.', '') }}</span>
                            </x-admin.td>

                            <x-admin.td numeric>
                                <span class="{{ $due > 0 ? 'text-danger' : 'text-ink-muted' }}">{{ number_format($due, 2, '.', '') }}</span>
                            </x-admin.td>

                            <x-admin.td>
                                @if ($customer->last_order_at !== null)
                                    <span class="font-mono text-[13px] tabular-nums text-ink">{{ \Illuminate\Support\Carbon::parse($customer->last_order_at)->format('d M Y') }}</span>
                                @else
                                    <span class="text-ink-muted">{{ __('Never') }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end">
                                    <x-admin.button :href="route('admin.customers.show', $customer)" variant="quiet" size="sm">{{ __('View') }}</x-admin.button>
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $customers->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
