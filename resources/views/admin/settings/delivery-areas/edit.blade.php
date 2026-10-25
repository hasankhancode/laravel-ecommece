<x-layouts.admin :title="__('Edit delivery charge')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Edit delivery charge')" />

        @include('admin.settings.delivery-areas._form')
    </div>
</x-layouts.admin>
