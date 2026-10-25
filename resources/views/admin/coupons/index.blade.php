<x-layouts.admin :title="__('Coupons')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Coupons')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.coupons.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search code or name')"
                        :aria-label="__('Search coupons')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.coupons.create')" size="sm">{{ __('Add coupon') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        {{--
         | Four numbers, one strip: how many coupons there are, how many work right now,
         | how many have run out, and how often they have been used. Active is switch on,
         | inside the window and under the limit; expired is an end date gone by.
        --}}
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-admin border border-line bg-line sm:grid-cols-4">
            @foreach ([
                ['label' => __('Total'), 'value' => $total],
                ['label' => __('Active'), 'value' => $active],
                ['label' => __('Expired'), 'value' => $expired],
                ['label' => __('Used'), 'value' => $used],
            ] as $stat)
                <div class="bg-surface px-5 py-4">
                    <dt class="label-micro text-ink-muted">{{ $stat['label'] }}</dt>
                    <dd class="mt-1.5 font-mono text-[18px] leading-none font-semibold tabular-nums text-ink">{{ $stat['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($coupons->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No coupons match this search.') : __('No coupons yet.')"
                :description="$search === '' ? __('A coupon is a code a customer types to take something off an order.') : null"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.coupons.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.coupons.create')" size="sm">{{ __('Add coupon') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Coupon'), __('Discount'), __('Conditions'), __('Used'), __('Validity'), __('Status'), __('Actions')]">
                    @foreach ($coupons as $coupon)
                        @php
                            $on = $coupon->isActive();
                            $ended = $coupon->hasEnded();
                            $conditions = $coupon->conditionsSummary();
                        @endphp

                        <tr>
                            <x-admin.td>
                                <span class="block font-mono text-[13px] font-semibold tracking-wide text-ink">{{ $coupon->code }}</span>

                                <span class="mt-0.5 block font-medium text-ink">{{ $coupon->name }}</span>

                                @if ($coupon->description !== null)
                                    <span class="mt-0.5 block max-w-[22rem] truncate text-[12px] text-ink-muted" title="{{ $coupon->description }}">{{ $coupon->description }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>{{ $coupon->discountLabel() }}</x-admin.td>

                            <x-admin.td muted>{{ $conditions !== '' ? $conditions : '—' }}</x-admin.td>

                            <x-admin.td numeric>{{ $coupon->usageLabel() }}</x-admin.td>

                            <x-admin.td>
                                <span class="text-[13px] {{ $ended ? 'text-ink-muted' : 'text-ink-soft' }}">{{ $coupon->validityLabel() }}</span>

                                @if ($ended)
                                    <span class="mt-1 block"><x-admin.badge>{{ __('Expired') }}</x-admin.badge></span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $on ? 'true' : 'false' }}"
                                        aria-label="{{ $on ? __('On — switch this coupon off') : __('Off — switch this coupon on') }}"
                                        class="group inline-flex items-center gap-2.5 rounded-admin focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                    >
                                        <span class="relative block h-5 w-9 shrink-0 rounded-admin transition-colors {{ $on ? 'bg-accent' : 'bg-line-strong group-hover:bg-ink-muted' }}">
                                            <span class="absolute top-0.5 left-0.5 size-4 rounded-[3px] bg-surface transition-transform {{ $on ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                        </span>

                                        <span class="text-[13px] font-medium {{ $on ? 'text-ink' : 'text-ink-muted' }}">
                                            {{ $on ? __('On') : __('Off') }}
                                        </span>
                                    </button>
                                </form>
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.coupons.edit', $coupon)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.coupons.destroy', $coupon)" :subject="$coupon->code" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $coupons->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
