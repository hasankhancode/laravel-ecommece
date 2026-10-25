<x-layouts.admin :title="__('Tracking Integrations')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Tracking Integrations')">
            <x-slot:actions>
                @can('tracking.create')
                    <x-admin.button :href="route('admin.settings.tracking.create')" size="sm">{{ __('New integration') }}</x-admin.button>
                @endcan
            </x-slot:actions>
        </x-admin.page-header>

        {{--
         | What is live, then the three platforms that carry a pixel. Tag Manager is in the
         | list but has no counter of its own: it holds containers, not pixels.
        --}}
        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-admin border border-line bg-line sm:grid-cols-4">
            @foreach ([
                ['label' => __('Total active'), 'value' => $totalActive],
                ['label' => __('Facebook'), 'value' => $facebook],
                ['label' => __('Google Analytics'), 'value' => $analytics],
                ['label' => __('TikTok'), 'value' => $tiktok],
            ] as $stat)
                <div class="bg-surface px-5 py-4">
                    <dt class="label-micro text-ink-muted">{{ $stat['label'] }}</dt>
                    <dd class="mt-1.5 font-mono text-[18px] leading-none font-semibold tabular-nums text-ink">{{ $stat['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($integrations->isEmpty())
            <x-admin.empty-state
                :title="__('No tracking integrations yet.')"
                :description="__('An integration is the pixel or tag that reports what the shop sells, and where it reports to.')"
            >
                @can('tracking.create')
                    <x-slot:actions>
                        <x-admin.button :href="route('admin.settings.tracking.create')" size="sm">{{ __('New integration') }}</x-admin.button>
                    </x-slot:actions>
                @endcan
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Platform'), __('Integration'), __('Server-side'), __('Status'), __('Actions')]">
                    @foreach ($integrations as $integration)
                        @php
                            $on = $integration->isActive();
                            $masked = $integration->maskedToken();
                        @endphp

                        <tr>
                            <x-admin.td>
                                <span class="flex items-center gap-3">
                                    <x-admin.platform-icon :platform="$integration->platform" />

                                    <span class="font-medium text-ink">{{ $integration->platformLabel() }}</span>
                                </span>
                            </x-admin.td>

                            <x-admin.td>
                                <span class="block font-medium text-ink">{{ $integration->name }}</span>

                                {{-- One column, three names: the row says which identity this is
                                     rather than leaving the reader to guess from the shape. --}}
                                <span class="mt-0.5 block">
                                    <span class="label-micro text-ink-muted">{{ $integration->identifierLabel() }}</span>
                                    <span class="font-mono text-[12px] tabular-nums text-ink-soft">{{ $integration->identifier }}</span>
                                </span>

                                @if ($masked !== null)
                                    <span class="mt-0.5 block">
                                        <span class="label-micro text-ink-muted">{{ __('Token') }}</span>
                                        <span class="font-mono text-[12px] text-ink-muted">{{ $masked }}</span>
                                    </span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                @if ($integration->server_side)
                                    <x-admin.badge variant="accent">{{ __('Server-side') }}</x-admin.badge>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                @can('tracking.update')
                                    <form method="POST" action="{{ route('admin.settings.tracking.toggle', $integration) }}">
                                        @csrf
                                        @method('PATCH')

                                        <button
                                            type="submit"
                                            role="switch"
                                            aria-checked="{{ $on ? 'true' : 'false' }}"
                                            aria-label="{{ $on ? __('On — switch this integration off') : __('Off — switch this integration on') }}"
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
                                    @can('tracking.update')
                                        <x-admin.button :href="route('admin.settings.tracking.edit', $integration)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>
                                    @endcan

                                    @can('tracking.delete')
                                        <x-admin.delete-action :action="route('admin.settings.tracking.destroy', $integration)" :subject="$integration->name" />
                                    @endcan
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $integrations->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
