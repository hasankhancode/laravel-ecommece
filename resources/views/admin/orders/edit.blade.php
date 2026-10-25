<x-layouts.admin :title="$title">
    <div class="mx-auto max-w-7xl space-y-6">
        <x-admin.page-header :title="$title" />

        @include('admin.orders._form')
    </div>
</x-layouts.admin>
