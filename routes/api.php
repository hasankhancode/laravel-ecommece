<?php

use App\Http\Controllers\Admin\PathaoLocationController;
use App\Http\Controllers\Api\V1\Admin\AuthController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\CouponController;
use App\Http\Controllers\Api\V1\Admin\CourierController;
use App\Http\Controllers\Api\V1\Admin\CustomerController;
use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\DeliveryAreaController;
use App\Http\Controllers\Api\V1\Admin\OrderController;
use App\Http\Controllers\Api\V1\Admin\PageController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\SettingsController;
use App\Http\Controllers\Api\V1\Admin\SliderController;
use App\Http\Controllers\Api\V1\Admin\StaffController;
use App\Http\Controllers\Api\V1\Admin\TrackingIntegrationController;
use App\Http\Controllers\Api\V1\BrandingController;
use Illuminate\Support\Facades\Route;

Route::get('v1/branding', BrandingController::class)->middleware('throttle:60,1');

Route::prefix('v1/admin')->name('api.v1.admin.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function (): void {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::put('password', [AuthController::class, 'updatePassword']);

        Route::get('dashboard', DashboardController::class)->middleware('admin.permission:dashboard.view');

        Route::get('orders/statuses', [OrderController::class, 'statuses'])->middleware('admin.permission:orders.view');
        Route::get('orders', [OrderController::class, 'index'])->middleware('admin.permission:orders.view');
        Route::post('orders', [OrderController::class, 'store'])->middleware('admin.permission:orders.create');
        Route::match(['put', 'patch'], 'orders/{order}', [OrderController::class, 'update'])->middleware('admin.permission:orders.update');
        Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('admin.permission:orders.view');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('admin.permission:orders.update');
        Route::post('orders/{order}/comment', [OrderController::class, 'comment'])->middleware('admin.permission:orders.update');

        Route::get('products', [ProductController::class, 'index'])->middleware('admin.permission:products.view');
        Route::get('products/{product}', [ProductController::class, 'show'])->middleware('admin.permission:products.view');
        Route::post('products', [ProductController::class, 'store'])->middleware('admin.permission:products.create');
        Route::match(['put', 'patch'], 'products/{product}', [ProductController::class, 'update'])->middleware('admin.permission:products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->middleware('admin.permission:products.delete');
        Route::post('products/{product}/images', [ProductController::class, 'uploadImage'])->middleware('admin.permission:products.update');
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'deleteImage'])->middleware('admin.permission:products.update');
        Route::post('products/{product}/variants', [ProductController::class, 'storeVariant'])->middleware('admin.permission:products.update');
        Route::patch('products/{product}/variants/{variant}', [ProductController::class, 'updateVariant'])->middleware('admin.permission:products.update');
        Route::delete('products/{product}/variants/{variant}', [ProductController::class, 'destroyVariant'])->middleware('admin.permission:products.update');

        Route::get('categories', [CategoryController::class, 'index'])->middleware('admin.permission:categories.view');
        Route::post('categories', [CategoryController::class, 'store'])->middleware('admin.permission:categories.create');
        Route::match(['put', 'patch'], 'categories/{category}', [CategoryController::class, 'update'])->middleware('admin.permission:categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->middleware('admin.permission:categories.delete');

        Route::get('customers', [CustomerController::class, 'index'])->middleware('admin.permission:customers.view');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->middleware('admin.permission:customers.view');

        Route::get('coupons', [CouponController::class, 'index'])->middleware('admin.permission:coupons.view');
        Route::get('coupons/{coupon}', [CouponController::class, 'show'])->middleware('admin.permission:coupons.view');
        Route::post('coupons', [CouponController::class, 'store'])->middleware('admin.permission:coupons.create');
        Route::match(['put', 'patch'], 'coupons/{coupon}', [CouponController::class, 'update'])->middleware('admin.permission:coupons.update');
        Route::patch('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->middleware('admin.permission:coupons.update');
        Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->middleware('admin.permission:coupons.delete');

        Route::get('sliders', [SliderController::class, 'index'])->middleware('admin.permission:sliders.view');
        Route::post('sliders', [SliderController::class, 'store'])->middleware('admin.permission:sliders.create');
        Route::match(['put', 'patch'], 'sliders/{slider}', [SliderController::class, 'update'])->middleware('admin.permission:sliders.update');
        Route::patch('sliders/{slider}/details', [SliderController::class, 'updateDetails'])->middleware('admin.permission:sliders.update');
        Route::patch('sliders/{slider}/toggle', [SliderController::class, 'toggle'])->middleware('admin.permission:sliders.update');
        Route::delete('sliders/{slider}', [SliderController::class, 'destroy'])->middleware('admin.permission:sliders.delete');

        Route::get('couriers/pathao/cities', [PathaoLocationController::class, 'cities'])->middleware('admin.permission:orders.view');
        Route::get('couriers/pathao/cities/{city}/zones', [PathaoLocationController::class, 'zones'])->middleware('admin.permission:orders.view')->whereNumber('city');
        Route::get('couriers/pathao/zones/{zone}/areas', [PathaoLocationController::class, 'areas'])->middleware('admin.permission:orders.view')->whereNumber('zone');

        Route::get('couriers', [CourierController::class, 'index'])->middleware('admin.permission:couriers.view');
        Route::post('couriers', [CourierController::class, 'store'])->middleware('admin.permission:couriers.create');
        Route::match(['put', 'patch'], 'couriers/{courier}', [CourierController::class, 'update'])->middleware('admin.permission:couriers.update');
        Route::match(['put', 'patch'], 'couriers/{courier}/configure', [CourierController::class, 'configure'])->middleware('admin.permission:couriers.update');
        Route::patch('couriers/{courier}/toggle', [CourierController::class, 'toggle'])->middleware('admin.permission:couriers.update');
        Route::delete('couriers/{courier}', [CourierController::class, 'destroy'])->middleware('admin.permission:couriers.delete');

        Route::get('delivery-areas', [DeliveryAreaController::class, 'index'])->middleware('admin.permission:settings.view');
        Route::post('delivery-areas', [DeliveryAreaController::class, 'store'])->middleware('admin.permission:settings.update');
        Route::match(['put', 'patch'], 'delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'update'])->middleware('admin.permission:settings.update');
        Route::patch('delivery-areas/{delivery_area}/toggle', [DeliveryAreaController::class, 'toggle'])->middleware('admin.permission:settings.update');
        Route::delete('delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'destroy'])->middleware('admin.permission:settings.update');

        Route::get('pages', [PageController::class, 'index'])->middleware('admin.permission:settings.view');
        Route::put('pages/{page}', [PageController::class, 'update'])->middleware('admin.permission:settings.update');

        Route::get('tracking-integrations', [TrackingIntegrationController::class, 'index'])->middleware('admin.permission:tracking.view');
        Route::post('tracking-integrations', [TrackingIntegrationController::class, 'store'])->middleware('admin.permission:tracking.create');
        Route::match(['put', 'patch'], 'tracking-integrations/{tracking_integration}', [TrackingIntegrationController::class, 'update'])->middleware('admin.permission:tracking.update');
        Route::patch('tracking-integrations/{tracking_integration}/toggle', [TrackingIntegrationController::class, 'toggle'])->middleware('admin.permission:tracking.update');
        Route::delete('tracking-integrations/{tracking_integration}', [TrackingIntegrationController::class, 'destroy'])->middleware('admin.permission:tracking.delete');

        Route::get('staff', [StaffController::class, 'index'])->middleware('admin.permission:staff.view');
        Route::post('staff', [StaffController::class, 'store'])->middleware('admin.permission:staff.create');
        Route::get('roles', [StaffController::class, 'roles'])->middleware('admin.permission:roles.view');
        Route::get('permissions', [StaffController::class, 'permissions'])->middleware('admin.permission:permissions.view');
        Route::put('staff/{admin}/roles', [StaffController::class, 'updateRoles'])->middleware('admin.permission:staff.update');
        Route::delete('staff/{admin}', [StaffController::class, 'destroy'])->middleware('admin.permission:staff.delete');

        Route::get('settings', [SettingsController::class, 'show'])->middleware('admin.permission:settings.view');
        Route::put('settings', [SettingsController::class, 'update'])->middleware('admin.permission:settings.update');
    });
});
