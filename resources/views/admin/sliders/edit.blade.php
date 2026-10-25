<x-layouts.admin :title="__('Edit slide')">
    <div class="mx-auto max-w-[46rem] space-y-6">
        <x-admin.page-header :title="__('Edit slide')" />

        @include('admin.sliders._form')
    </div>
</x-layouts.admin>
