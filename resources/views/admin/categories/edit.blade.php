<x-layouts.admin :title="$category->name">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="$category->name" />

        @include('admin.categories._form', [
            'category' => $category,
            'action' => route('admin.categories.update', $category),
            'method' => 'PUT',
            'submitLabel' => __('Save changes'),
        ])
    </div>
</x-layouts.admin>
