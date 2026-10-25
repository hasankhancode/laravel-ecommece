<x-layouts.admin :title="__('Roles')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Roles')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.roles.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search roles')"
                        :aria-label="__('Search roles')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.roles.create')" size="sm">{{ __('Add role') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($roles->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No roles match this search.') : __('No roles yet.')"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.roles.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @else
                        <x-admin.button :href="route('admin.roles.create')" size="sm">{{ __('Add role') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Role'), __('Slug'), __('Permissions'), __('Staff'), __('Actions')]">
                    @foreach ($roles as $role)
                        <tr>
                            <x-admin.td>
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-ink">{{ $role->name }}</span>

                                    @if ($role->isSuperAdmin())
                                        <x-admin.badge variant="accent">{{ __('Full access') }}</x-admin.badge>
                                    @endif
                                </span>

                                @if ($role->description !== null)
                                    <span class="mt-1 block max-w-[52ch] text-[12px] leading-snug text-ink-muted">{{ $role->description }}</span>
                                @endif
                            </x-admin.td>

                            <x-admin.td numeric muted>{{ $role->slug }}</x-admin.td>
                            <x-admin.td numeric>{{ $role->permissions_count }}</x-admin.td>
                            <x-admin.td numeric>{{ $role->admins_count }}</x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.roles.edit', $role)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    @unless ($role->isSuperAdmin())
                                        <x-admin.delete-action :action="route('admin.roles.destroy', $role)" :subject="$role->name" />
                                    @endunless
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $roles->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
