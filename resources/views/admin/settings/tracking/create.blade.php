<x-layouts.admin :title="__('New integration')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('New integration')" />

        @include('admin.settings.tracking._form')
    </div>
</x-layouts.admin>
