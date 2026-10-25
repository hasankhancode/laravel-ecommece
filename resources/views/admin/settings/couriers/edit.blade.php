<x-layouts.admin :title="__('Edit courier')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Edit courier')" />

        @include('admin.settings.couriers._form')
    </div>
</x-layouts.admin>
