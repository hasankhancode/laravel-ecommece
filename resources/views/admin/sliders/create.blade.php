<x-layouts.admin :title="__('Add slide')">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="__('Add slide')" />

        @include('admin.sliders._form')
    </div>
</x-layouts.admin>
