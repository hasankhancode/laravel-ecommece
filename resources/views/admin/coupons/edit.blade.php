<x-layouts.admin :title="__('Edit coupon')">
    <div class="space-y-6">
        <x-admin.page-header :title="__('Edit coupon #:id', ['id' => $coupon->getKey()])" />

        @include('admin.coupons._form')
    </div>
</x-layouts.admin>
