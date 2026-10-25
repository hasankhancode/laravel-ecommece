<x-layouts.admin :title="__('Add product')">
    <div class="mx-auto max-w-[64rem] space-y-6">
        <x-admin.page-header :title="__('Add product')" />

        @include('admin.products._form', [
            'product' => null,
            'action' => route('admin.products.store'),
            'method' => 'POST',
            'submitLabel' => __('Create product'),
        ])
    </div>
</x-layouts.admin>
