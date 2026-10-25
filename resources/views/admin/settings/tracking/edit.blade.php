<x-layouts.admin :title="__('Edit integration')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Edit integration')" />

        @include('admin.settings.tracking._form')
    </div>
</x-layouts.admin>
