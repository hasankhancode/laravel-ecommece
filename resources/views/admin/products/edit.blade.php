<x-layouts.admin :title="$product->name">
    <div class="mx-auto max-w-[64rem] space-y-6">
        <x-admin.page-header :title="$product->name" />

        @include('admin.products._form', [
            'product' => $product,
            'action' => route('admin.products.update', $product),
            'method' => 'POST',
            'submitLabel' => __('Save changes'),
        ])
    </div>
</x-layouts.admin>
