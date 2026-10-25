<x-layouts.admin :title="$permission->name">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header
            :title="$permission->name"
            :description="__('Renaming the slug breaks the module that gates on it.')"
        />

        @include('admin.permissions._form', [
            'permission' => $permission,
            'action' => route('admin.permissions.update', $permission),
            'method' => 'PUT',
            'submitLabel' => __('Save changes'),
        ])
    </div>
</x-layouts.admin>
