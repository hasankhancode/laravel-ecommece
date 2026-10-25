<x-layouts.admin :title="__('Staff')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Staff')">
            <x-slot:actions>
                <form method="GET" action="{{ route('admin.admins.index') }}" class="flex items-center gap-2">
                    <x-admin.input
                        name="search"
                        type="search"
                        size="sm"
                        class="w-52"
                        :value="$search"
                        :placeholder="__('Search staff')"
                        :aria-label="__('Search staff')"
                    />

                    <x-admin.button type="submit" variant="secondary" size="sm">{{ __('Search') }}</x-admin.button>
                </form>

                <x-admin.button :href="route('admin.admins.create')" size="sm">{{ __('Add staff') }}</x-admin.button>
            </x-slot:actions>
        </x-admin.page-header>

        @if ($admins->isEmpty())
            <x-admin.empty-state
                :title="$search !== '' ? __('No staff match this search.') : __('No staff accounts yet.')"
            >
                <x-slot:actions>
                    @if ($search !== '')
                        <x-admin.button :href="route('admin.admins.index')" variant="secondary" size="sm">{{ __('Clear search') }}</x-admin.button>
                    @endif
                </x-slot:actions>
            </x-admin.empty-state>
        @else
            <div class="space-y-4">
                <x-admin.table :headers="[__('Staff'), __('Email'), __('Position'), __('Roles'), __('Actions')]">
                    @foreach ($admins as $admin)
                        <tr>
                            <x-admin.td>
                                <span class="font-medium text-ink">{{ $admin->name }}</span>
                            </x-admin.td>

                            <x-admin.td muted>{{ $admin->email }}</x-admin.td>
                            <x-admin.td muted>{{ $admin->position ?: __('Administrator') }}</x-admin.td>

                            <x-admin.td>
                                @if ($admin->roles->isEmpty())
                                    <span class="text-ink-muted">{{ __('No role') }}</span>
                                @else
                                    <span class="flex flex-wrap gap-1.5">
                                        @foreach ($admin->roles as $role)
                                            <x-admin.badge>{{ $role->name }}</x-admin.badge>
                                        @endforeach
                                    </span>
                                @endif
                            </x-admin.td>

                            <x-admin.td>
                                <div class="flex items-center justify-end gap-1">
                                    <x-admin.button :href="route('admin.admins.edit', $admin)" variant="quiet" size="sm">{{ __('Edit') }}</x-admin.button>

                                    @if (! $admin->is(auth('admin')->user()))
                                        <x-admin.delete-action :action="route('admin.admins.destroy', $admin)" :subject="$admin->name" />
                                    @endif
                                </div>
                            </x-admin.td>
                        </tr>
                    @endforeach
                </x-admin.table>

                {{ $admins->links('admin.pagination') }}
            </div>
        @endif
    </div>
</x-layouts.admin>
