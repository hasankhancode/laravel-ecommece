<x-layouts.admin :title="__('Delivery Charge')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Delivery Charge')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.settings.delivery-areas.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search areas')"
                        :aria-label="__('Search delivery areas')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.settings.delivery-areas.create')" size="sm">{{ __('Add delivery charge') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($areas->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No areas match this search.') : __('No delivery areas yet.')"
                :description="$search === '' ? __('Each area holds what delivery costs there.') : null"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.settings.delivery-areas.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.settings.delivery-areas.create')" size="sm">{{ __('Add delivery charge') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                @php
                    // The taka sign is not in the system mono stack, and a table header is set
                    // in that mono face. The `taka` utility sets just the symbol in the sans
                    // face, so it does not fall back to whatever font happens to carry it.
                    $chargeHeader = new \Illuminate\Support\HtmlString(
                        e(__('Charge')).' (<span class="taka">৳</span>)',
                    );
                @endphp

                {{-- The price list, in the order the shop set. The serial is the row's place
                     in the list, so it runs 1, 2, 3 across pages rather than naming the id. --}}
                <x-admin.table :headers="[__('No.'), __('Area'), $chargeHeader, __('Description'), __('Status'), __('Actions')]">
                    @foreach ($areas as $area)
                        @php
                            $on = $area->isActive();
                        @endphp

                        <tr>
                            <x-admin.td numeric>{{ $areas->firstItem() + $loop->index }}</x-admin.td>

                            <x-admin.td>
                                <span class="font-medium text-ink">{{ $area->name }}</span>
                            </x-admin.td>

                            <x-admin.td numeric>
                                <span class="text-ink">{{ $area->charge }}</span>
                            </x-admin.td>

                            <x-admin.td muted>
                                @if ($area->description !== null)
                                    <span class="block max-w-[24rem] truncate" title="{{ $area->description }}">{{ $area->description }}</span>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <form method="POST" action="{{ route('admin.settings.delivery-areas.toggle', $area) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $on ? 'true' : 'false' }}"
                                        aria-label="{{ $on ? __('On — switch this area off') : __('Off — switch this area on') }}"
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
                                    <x-admin.button :href="route('admin.settings.delivery-areas.edit', $area)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.settings.delivery-areas.destroy', $area)" :subject="$area->name" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $areas->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
