<x-layouts.admin :title="__('Add coupon')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Add coupon')" />

        @include('admin.coupons._form')
    </div>
</x-layouts.admin>
