<x-layouts.admin :title="__('Add courier')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Add courier')" />

        @include('admin.settings.couriers._form')
    </div>
</x-layouts.admin>
