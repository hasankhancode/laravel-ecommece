<x-layouts.admin :title="__('Add permission')">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="__('Add permission')" />

        @include('admin.permissions._form', [
            'permission' => null,
            'action' => route('admin.permissions.store'),
            'method' => 'POST',
            'submitLabel' => __('Create permission'),
        ])
    </div>
</x-layouts.admin>
