<x-layouts.admin :title="__('Add role')">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="__('Add role')" />

        @include('admin.roles._form', [
            'role' => null,
            'action' => route('admin.roles.store'),
            'method' => 'POST',
            'submitLabel' => __('Create role'),
        ])
    </div>
</x-layouts.admin>
