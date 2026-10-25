<x-layouts.admin :title="__('Couriers')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Couriers')">
            <x-slot:actions>
                @can('couriers.create')
                    <x-admin.button :href="route('admin.settings.couriers.create')" size="sm">{{ __('Add courier') }}</x-admin.button>
                @endcan
            </x-slot:actions>
        </x-admin.page-header>

        @if ($couriers->isEmpty())
            <x-admin.empty-state
                :title="__('No couriers yet.')"
                :description="__('A courier is who carries the parcel: its name and mark are what the order list shows once an order is booked with it.')"
            />
        @else
            <x-admin.table :headers="[__('Courier'), __('Kind'), __('Status'), __('Actions')]">
                @foreach ($couriers as $courier)
                    @php($on = $courier->active)

                    <tr>
                        <x-admin.td>
                            <span class="flex items-center gap-3">
                                @if ($courier->logoUrl() !== null)
                                    <img
                                        src="{{ $courier->logoUrl() }}"
                                        alt=""
                                        width="48"
                                        height="24"
                                        decoding="async"
                                        class="h-6 w-auto max-w-24 shrink-0 rounded-admin border border-line bg-surface object-contain p-0.5"
                                    />
                                @else
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-admin bg-accent-soft font-mono text-[13px] font-semibold text-accent-deep" aria-hidden="true">
                                        {{ $courier->monogram() }}
                                    </span>
                                @endif

                                <span class="min-w-0">
                                    <span class="block truncate font-medium text-ink">{{ $courier->name }}</span>

                                    @if ($courier->is_static && ! $courier->isConfigured())
                                        <span class="label-micro text-ink-muted">{{ __('Not configured') }}</span>
                                    @endif
                                </span>
                            </span>
                        </x-admin.td>

                        <x-admin.td>
                            @if ($courier->is_static)
                                <x-admin.badge variant="accent">{{ __('Built in') }}</x-admin.badge>
                            @else
                                <span class="text-ink-muted">{{ __('Booked by hand') }}</span>
                            @endif
                        </x-admin.td>

                        <x-admin.td>
                            @can('couriers.update')
                                <form method="POST" action="{{ route('admin.settings.couriers.toggle', $courier) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $on ? 'true' : 'false' }}"
                                        aria-label="{{ $on ? __('On — switch this courier off') : __('Off — switch this courier on') }}"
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
                            @else
                                <span class="text-[13px] font-medium {{ $on ? 'text-ink' : 'text-ink-muted' }}">{{ $on ? __('On') : __('Off') }}</span>
                            @endcan
                        </x-admin.td>

                        <x-admin.td>
                            <div class="flex items-center justify-end gap-1">
                                @if ($courier->is_static)
                                    @can('couriers.update')
                                        <x-admin.button :href="route('admin.settings.couriers.configure', $courier)" variant="quiet" size="sm">
                                            {{ __('Configure') }}
                                        </x-admin.button>
                                    @endcan
                                @else
                                    @can('couriers.update')
                                        <x-admin.button :href="route('admin.settings.couriers.edit', $courier)" variant="quiet" size="sm">
                                            {{ __('Edit') }}
                                        </x-admin.button>
                                    @endcan

                                    @can('couriers.delete')
                                        <x-admin.delete-action :action="route('admin.settings.couriers.destroy', $courier)" :subject="$courier->name" />
                                    @endcan
                                @endif
                            </div>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </div>
</x-layouts.admin>
