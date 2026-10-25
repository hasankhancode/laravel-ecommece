<x-layouts.admin :title="__('Permissions')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Permissions')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.permissions.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search permissions')"
                        :aria-label="__('Search permissions')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.permissions.create')" size="sm">{{ __('Add permission') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($permissions->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No permissions match this search.') : __('No permissions yet.')"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.permissions.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.permissions.create')" size="sm">{{ __('Add permission') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Permission'), __('Slug'), __('Group'), __('Roles'), __('Actions')]">
                    @foreach ($permissions as $permission)
                        <tr>
                            <x-admin.td>
                                <span class="font-medium text-ink">{{ $permission->name }}</span>

                                @if ($permission->description !== null)
                                    <span class="mt-1 block max-w-[52ch] text-[12px] leading-snug text-ink-muted">{{ $permission->description }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td numeric muted>{{ $permission->slug }}</x-admin.td>
                            <x-admin.td muted>{{ $permission->group ?? __('Ungrouped') }}</x-admin.td>
                            <x-admin.td numeric>{{ $permission->roles_count }}</x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.permissions.edit', $permission)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    <x-admin.delete-action :action="route('admin.permissions.destroy', $permission)" :subject="$permission->name" />
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $permissions->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
