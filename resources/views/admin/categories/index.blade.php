<x-layouts.admin :title="__('Categories')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Categories')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.categories.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search categories')"
                        :aria-label="__('Search categories')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.categories.create')" size="sm">{{ __('Add category') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($rows->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No categories match this search.') : __('No categories yet.')"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.categories.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.categories.create')" size="sm">{{ __('Add category') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Icon'), __('Name'), __('Slug'), __('Level'), __('Status'), __('Actions')]">
                    @foreach ($rows as $category)
                        <tr @if ($category->depth > 1) class="bg-canvas/40" @endif>
                            <x-admin.td>
                                @if ($category->iconUrl() !== null)
                                    <img
                                        src="{{ $category->iconUrl() }}"
                                        alt=""
                                        width="28"
                                        height="28"
                                        loading="lazy"
                                        decoding="async"
                                        class="size-7 rounded-admin border border-line bg-canvas object-cover"
                                    />
                                @else
                                    <span class="block size-7 rounded-admin border border-dashed border-line" aria-hidden="true"></span>
                                    <span class="sr-only">{{ __('No icon') }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <span @class(['flex flex-col', 'pl-6' => $category->depth === 2, 'pl-12' => $category->depth === 3])>
                                    <span class="font-medium text-ink">{{ $category->name }}</span>

                                    @if ($search !== '' && $category->depth > 1)
                                        <span class="text-[12px] leading-snug text-ink-muted">{{ $category->path() }}</span>
                                    @endif
                                </span>
                            </x-admin.td>

                            <x-admin.td numeric muted>{{ $category->slug }}</x-admin.td>

                            <x-admin.td>
                                <x-admin.badge>{{ $category->levelLabel() }}</x-admin.badge>
                            </x-admin.td>

                            <x-admin.td>
                                <x-admin.badge :variant="$category->isActive() ? 'accent' : 'neutral'">
                                    {{ $category->isActive() ? __('Active') : __('Inactive') }}
                                </x-admin.badge>
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.categories.edit', $category)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.categories.destroy', $category)" :subject="$category->name" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $paginator->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
