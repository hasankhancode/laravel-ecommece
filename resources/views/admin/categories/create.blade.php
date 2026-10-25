<x-layouts.admin :title="__('Add category')">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="__('Add category')" />

        @include('admin.categories._form', [
            'category' => null,
            'action' => route('admin.categories.store'),
            'method' => 'POST',
            'submitLabel' => __('Create category'),
        ])
    </div>
</x-layouts.admin>
