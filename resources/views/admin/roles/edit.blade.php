<x-layouts.admin :title="$role->name">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header
            :title="$role->name"
            :description="$role->isSuperAdmin() ? __('Every permission is always on for this role.') : null"
        />

        @include('admin.roles._form', [
            'role' => $role,
            'action' => route('admin.roles.update', $role),
            'method' => 'PUT',
            'submitLabel' => __('Save changes'),
        ])
    </div>
</x-layouts.admin>
