<x-layouts.admin :title="__('New order')">
    <div class="mx-auto max-w-7xl space-y-6">
        <x-admin.page-header :title="__('New order')" />

        @include('admin.orders._form')
    </div>
</x-layouts.admin>
