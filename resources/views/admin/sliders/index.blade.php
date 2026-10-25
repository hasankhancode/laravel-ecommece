<x-layouts.admin :title="__('Slider')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Slider')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.sliders.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search by link')"
                        :aria-label="__('Search slides')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.sliders.create')" size="sm">{{ __('Add slide') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($sliders->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No slides match this search.') : __('No slides yet.')"
                :description="$search === '' ? __('Slides are the banners the storefront home page runs through.') : null"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.sliders.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.sliders.create')" size="sm">{{ __('Add slide') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                {{-- The run, in the order the shop set. The status cell is the one control in
                     the row that writes on its own: a switch that lifts a slide in or out
                     without opening its form, the same way the row's delete works. --}}
                <x-admin.table :headers="[__('Banner'), __('Link'), __('Position'), __('Status'), __('Actions')]">
                    @foreach ($sliders as $slider)
                        @php
                            $active = $slider->isActive();
                        @endphp

                        <tr>
                            <x-admin.td>
                                <img
                                    src="{{ $slider->thumbUrl() }}"
                                    alt=""
                                    width="160"
                                    height="53"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-12 w-auto rounded-admin border border-line bg-canvas object-cover"
                                />
                            </x-admin.td>

                            <x-admin.td>
                                @if ($slider->link !== null)
                                    <span class="block max-w-[28rem] truncate font-mono text-[12px] text-ink" title="{{ $slider->link }}">{{ $slider->link }}</span>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td numeric>{{ $slider->position }}</x-admin.td>

                            <x-admin.td>
                                <form method="POST" action="{{ route('admin.sliders.toggle', $slider) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $active ? 'true' : 'false' }}"
                                        aria-label="{{ $active ? __('Active — switch this slide off') : __('Inactive — switch this slide on') }}"
                                        class="group inline-flex items-center gap-2.5 rounded-admin focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none"
                                    >
                                        <span class="relative block h-5 w-9 shrink-0 rounded-admin transition-colors {{ $active ? 'bg-accent' : 'bg-line-strong group-hover:bg-ink-muted' }}">
                                            <span class="absolute top-0.5 left-0.5 size-4 rounded-[3px] bg-surface transition-transform {{ $active ? 'translate-x-4' : 'translate-x-0' }}"></span>
                                        </span>

                                        <span class="text-[13px] font-medium {{ $active ? 'text-ink' : 'text-ink-muted' }}">
                                            {{ $active ? __('Active') : __('Inactive') }}
                                        </span>
                                    </button>
                                </form>
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.sliders.edit', $slider)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.sliders.destroy', $slider)" :subject="__('this slide')" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $sliders->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
