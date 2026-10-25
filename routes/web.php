<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\Auth\ForgotPasswordController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CourierController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerLookupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryAreaController;
use App\Http\Controllers\Admin\GeneralSettingsController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PathaoLocationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\TrackingIntegrationController;
use App\Http\Controllers\Frontend\Account\AuthController as AccountAuthController;
use App\Http\Controllers\Frontend\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Frontend\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Frontend\Account\ProfileController as AccountProfileController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\OrderTrackingController;
use App\Http\Controllers\Frontend\PageController as FrontendPageController;
use App\Http\Controllers\Frontend\ProductController as FrontendProductController;
use App\Http\Controllers\Frontend\SearchController;
use App\Http\Controllers\Frontend\SeoAssetsController;
use App\Http\Controllers\IndexNowController;
use App\Http\Controllers\SecurityTxtController;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

/*
 * The frontend. It has no session-guarded pages yet, so everything here answers to
 * anyone: the bag lives in the session and is read back on every request.
 */
Route::get('/', HomeController::class)->name('home');
Route::get('search', SearchController::class)->name('frontend.search');
Route::get('category/{category:slug}', SearchController::class)->name('frontend.category');
Route::get('sitemap.xml', [SeoAssetsController::class, 'sitemap'])->name('sitemap');
Route::get('sitemap-pages.xml', [SeoAssetsController::class, 'pagesSitemap'])->name('sitemap.pages');
Route::get('sitemap-products-{page}.xml', [SeoAssetsController::class, 'productSitemap'])
    ->whereNumber('page')
    ->name('sitemap.products');
Route::get('llms.txt', [SeoAssetsController::class, 'llms'])->name('llms');
Route::get('robots.txt', [SeoAssetsController::class, 'robots'])->name('robots');
Route::get('.well-known/security.txt', SecurityTxtController::class)->name('security.txt');
Route::get('{indexNowKey}.txt', [IndexNowController::class, 'key'])
    ->where('indexNowKey', '[A-Za-z0-9-]{8,128}')
    ->name('indexnow.key');
Route::get('checkout', [CheckoutController::class, 'index'])->name('frontend.checkout');
Route::post('checkout', [CheckoutController::class, 'store'])->name('frontend.checkout.store');
Route::post('checkout/summary', [CheckoutController::class, 'summary'])->name('frontend.checkout.summary');
Route::post('checkout/coupon', [CheckoutController::class, 'applyCoupon'])->name('frontend.checkout.coupon.apply');
Route::delete('checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('frontend.checkout.coupon.remove');
Route::get('order/{token}', [CheckoutController::class, 'received'])->name('frontend.order.received');

Route::get('track-order', [OrderTrackingController::class, 'index'])->name('frontend.track-order');
Route::post('track-order', [OrderTrackingController::class, 'track'])
    ->middleware('throttle:10,1')
    ->name('frontend.track-order.lookup');

Route::prefix('account')->name('frontend.account.')->group(function (): void {
    Route::middleware('auth:customer')->group(function (): void {
        Route::get('/', AccountDashboardController::class)->name('dashboard');

        Route::get('orders', [AccountOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AccountOrderController::class, 'show'])->name('orders.show');

        Route::get('profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AccountProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [AccountProfileController::class, 'password'])->name('profile.password');

        Route::post('logout', [AccountAuthController::class, 'destroy'])->name('logout');
    });

    Route::get('login', [AccountAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AccountAuthController::class, 'login'])
        ->middleware('throttle:20,1')
        ->name('login.store');

    Route::get('register', [AccountAuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AccountAuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('register.store');
});
Route::get('product/{product:slug}', FrontendProductController::class)->name('frontend.product');

Route::get('{slug}', FrontendPageController::class)
    ->whereIn('slug', array_keys(Page::PAGES))
    ->name('frontend.page');

Route::name('frontend.')->group(function (): void {
    Route::get('home/sections', [HomeController::class, 'sections'])->name('sections');
    Route::post('cart/items', [CartController::class, 'store'])->name('cart.store');
    Route::patch('cart/items/{product}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('cart/items/{product}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::get('cart/panel', [CartController::class, 'panel'])->name('cart.panel');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');

        // A forgotten password. Both of these are behind the signed-out guard, because a
        // signed-in staff member changes their password on their own profile, not here.
        Route::get('forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
        Route::get('reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('reset-password', [ResetPasswordController::class, 'store'])->name('password.update');
    });

    Route::middleware('auth:admin')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('admin.permission:roles.view')->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])
            ->middleware('admin.permission:roles.create')->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('admin.permission:roles.create')->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('admin.permission:roles.update')->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('admin.permission:roles.update')->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('admin.permission:roles.delete')->name('roles.destroy');

        Route::get('permissions', [PermissionController::class, 'index'])
            ->middleware('admin.permission:permissions.view')->name('permissions.index');
        Route::get('permissions/create', [PermissionController::class, 'create'])
            ->middleware('admin.permission:permissions.create')->name('permissions.create');
        Route::post('permissions', [PermissionController::class, 'store'])
            ->middleware('admin.permission:permissions.create')->name('permissions.store');
        Route::get('permissions/{permission}/edit', [PermissionController::class, 'edit'])
            ->middleware('admin.permission:permissions.update')->name('permissions.edit');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])
            ->middleware('admin.permission:permissions.update')->name('permissions.update');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])
            ->middleware('admin.permission:permissions.delete')->name('permissions.destroy');

        // The signed in administrator's own account. No permission: it is always yours.
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');

        Route::get('admins', [AdminUserController::class, 'index'])
            ->middleware('admin.permission:staff.view')->name('admins.index');
        Route::get('admins/create', [AdminUserController::class, 'create'])
            ->middleware('admin.permission:staff.create')->name('admins.create');
        Route::post('admins', [AdminUserController::class, 'store'])
            ->middleware('admin.permission:staff.create')->name('admins.store');
        Route::get('admins/{admin}/edit', [AdminUserController::class, 'edit'])
            ->middleware('admin.permission:staff.update')->name('admins.edit');
        Route::put('admins/{admin}', [AdminUserController::class, 'update'])
            ->middleware('admin.permission:staff.update')->name('admins.update');
        Route::delete('admins/{admin}', [AdminUserController::class, 'destroy'])
            ->middleware('admin.permission:staff.delete')->name('admins.destroy');

        Route::get('categories', [CategoryController::class, 'index'])
            ->middleware('admin.permission:categories.view')->name('categories.index');
        Route::get('categories/create', [CategoryController::class, 'create'])
            ->middleware('admin.permission:categories.create')->name('categories.create');
        Route::post('categories', [CategoryController::class, 'store'])
            ->middleware('admin.permission:categories.create')->name('categories.store');
        Route::get('categories/{category}/edit', [CategoryController::class, 'edit'])
            ->middleware('admin.permission:categories.update')->name('categories.edit');
        Route::put('categories/{category}', [CategoryController::class, 'update'])
            ->middleware('admin.permission:categories.update')->name('categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])
            ->middleware('admin.permission:categories.delete')->name('categories.destroy');

        Route::get('products', [ProductController::class, 'index'])
            ->middleware('admin.permission:products.view')->name('products.index');
        Route::get('products/create', [ProductController::class, 'create'])
            ->middleware('admin.permission:products.create')->name('products.create');
        Route::post('products', [ProductController::class, 'store'])
            ->middleware('admin.permission:products.create')->name('products.store');
        Route::get('products/{product}/edit', [ProductController::class, 'edit'])
            ->middleware('admin.permission:products.update')->name('products.edit');
        // Also POST: the edit form must not carry a spoofed _method, because a photo
        // delete submits the same form to a different action.
        Route::match(['post', 'put'], 'products/{product}', [ProductController::class, 'update'])
            ->middleware('admin.permission:products.update')->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])
            ->middleware('admin.permission:products.delete')->name('products.destroy');

        // The frontend's home-page banners: one image, an optional link and a place in
        // the run. The toggle is its own action because the list flips a slide without
        // opening the form for it.
        Route::get('sliders', [SliderController::class, 'index'])
            ->middleware('admin.permission:sliders.view')->name('sliders.index');
        Route::get('sliders/create', [SliderController::class, 'create'])
            ->middleware('admin.permission:sliders.create')->name('sliders.create');
        Route::post('sliders', [SliderController::class, 'store'])
            ->middleware('admin.permission:sliders.create')->name('sliders.store');
        Route::patch('sliders/{slider}/toggle', [SliderController::class, 'toggle'])
            ->middleware('admin.permission:sliders.update')->name('sliders.toggle');
        Route::get('sliders/{slider}/edit', [SliderController::class, 'edit'])
            ->middleware('admin.permission:sliders.update')->name('sliders.edit');
        Route::put('sliders/{slider}', [SliderController::class, 'update'])
            ->middleware('admin.permission:sliders.update')->name('sliders.update');
        Route::delete('sliders/{slider}', [SliderController::class, 'destroy'])
            ->middleware('admin.permission:sliders.delete')->name('sliders.destroy');

        // Discount codes. Nothing redeems one yet: the console writes and reads the rules a
        // checkout will enforce later, and the usage count stays where it starts.
        Route::get('coupons', [CouponController::class, 'index'])
            ->middleware('admin.permission:coupons.view')->name('coupons.index');
        Route::get('coupons/create', [CouponController::class, 'create'])
            ->middleware('admin.permission:coupons.create')->name('coupons.create');
        Route::post('coupons', [CouponController::class, 'store'])
            ->middleware('admin.permission:coupons.create')->name('coupons.store');
        Route::get('coupons/options', [CouponController::class, 'options'])
            ->middleware('admin.permission:coupons.create,coupons.update')->name('coupons.options');
        Route::patch('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])
            ->middleware('admin.permission:coupons.update')->name('coupons.toggle');
        Route::get('coupons/{coupon}/edit', [CouponController::class, 'edit'])
            ->middleware('admin.permission:coupons.update')->name('coupons.edit');
        Route::put('coupons/{coupon}', [CouponController::class, 'update'])
            ->middleware('admin.permission:coupons.update')->name('coupons.update');
        Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])
            ->middleware('admin.permission:coupons.delete')->name('coupons.destroy');

        // The shop's own identity, contacts, colours and SEO. Nothing on the frontend
        // reads them yet; the console writes them so the frontend can, and the console's
        // own wordmark stays on config('app.name').
        Route::get('settings/general', [GeneralSettingsController::class, 'edit'])
            ->middleware('admin.permission:settings.view')->name('settings.general');
        Route::put('settings/general', [GeneralSettingsController::class, 'update'])
            ->middleware('admin.permission:settings.update')->name('settings.general.update');

        // What delivery costs, by area: the shop's price list. The order form still asks
        // for a charge by hand; wiring it to these rows is a later step.
        Route::get('settings/delivery-areas', [DeliveryAreaController::class, 'index'])
            ->middleware('admin.permission:settings.view')->name('settings.delivery-areas.index');
        Route::get('settings/delivery-areas/create', [DeliveryAreaController::class, 'create'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.create');
        Route::post('settings/delivery-areas', [DeliveryAreaController::class, 'store'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.store');
        Route::patch('settings/delivery-areas/{delivery_area}/toggle', [DeliveryAreaController::class, 'toggle'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.toggle');
        Route::get('settings/delivery-areas/{delivery_area}/edit', [DeliveryAreaController::class, 'edit'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.edit');
        Route::put('settings/delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'update'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.update');
        Route::delete('settings/delivery-areas/{delivery_area}', [DeliveryAreaController::class, 'destroy'])
            ->middleware('admin.permission:settings.update')->name('settings.delivery-areas.destroy');

        // The four policy pages. Seeded, so there is no create and no delete: a page is only
        // ever written.
        Route::get('settings/pages', [PageController::class, 'index'])
            ->middleware('admin.permission:settings.view')->name('settings.pages.index');
        Route::get('settings/pages/{page}/edit', [PageController::class, 'edit'])
            ->middleware('admin.permission:settings.update')->name('settings.pages.edit');
        Route::put('settings/pages/{page}', [PageController::class, 'update'])
            ->middleware('admin.permission:settings.update')->name('settings.pages.update');

        // What reports the shop's traffic: the pixels and tags a frontend will read one
        // day. Nothing here is rendered anywhere yet; this is the record of it.
        Route::get('settings/tracking-integrations', [TrackingIntegrationController::class, 'index'])
            ->middleware('admin.permission:tracking.view')->name('settings.tracking.index');
        Route::get('settings/tracking-integrations/create', [TrackingIntegrationController::class, 'create'])
            ->middleware('admin.permission:tracking.create')->name('settings.tracking.create');
        Route::post('settings/tracking-integrations', [TrackingIntegrationController::class, 'store'])
            ->middleware('admin.permission:tracking.create')->name('settings.tracking.store');
        Route::patch('settings/tracking-integrations/{tracking_integration}/toggle', [TrackingIntegrationController::class, 'toggle'])
            ->middleware('admin.permission:tracking.update')->name('settings.tracking.toggle');
        Route::get('settings/tracking-integrations/{tracking_integration}/edit', [TrackingIntegrationController::class, 'edit'])
            ->middleware('admin.permission:tracking.update')->name('settings.tracking.edit');
        Route::put('settings/tracking-integrations/{tracking_integration}', [TrackingIntegrationController::class, 'update'])
            ->middleware('admin.permission:tracking.update')->name('settings.tracking.update');
        Route::delete('settings/tracking-integrations/{tracking_integration}', [TrackingIntegrationController::class, 'destroy'])
            ->middleware('admin.permission:tracking.delete')->name('settings.tracking.destroy');

        // Who carries the parcel. A seeded row is the application's own integration and only
        // its configuration is editable; the rest are couriers the shop books by hand.
        Route::get('settings/couriers', [CourierController::class, 'index'])
            ->middleware('admin.permission:couriers.view')->name('settings.couriers.index');
        Route::get('settings/couriers/create', [CourierController::class, 'create'])
            ->middleware('admin.permission:couriers.create')->name('settings.couriers.create');
        Route::post('settings/couriers', [CourierController::class, 'store'])
            ->middleware('admin.permission:couriers.create')->name('settings.couriers.store');
        Route::patch('settings/couriers/{courier}/toggle', [CourierController::class, 'toggle'])
            ->middleware('admin.permission:couriers.update')->name('settings.couriers.toggle');
        Route::get('settings/couriers/{courier}/configure', [CourierController::class, 'configure'])
            ->middleware('admin.permission:couriers.update')->name('settings.couriers.configure');
        Route::put('settings/couriers/{courier}/configure', [CourierController::class, 'saveConfiguration'])
            ->middleware('admin.permission:couriers.update')->name('settings.couriers.configure.update');
        Route::get('settings/couriers/{courier}/edit', [CourierController::class, 'edit'])
            ->middleware('admin.permission:couriers.update')->name('settings.couriers.edit');
        Route::put('settings/couriers/{courier}', [CourierController::class, 'update'])
            ->middleware('admin.permission:couriers.update')->name('settings.couriers.update');
        Route::delete('settings/couriers/{courier}', [CourierController::class, 'destroy'])
            ->middleware('admin.permission:couriers.delete')->name('settings.couriers.destroy');

        // The courier's own address lists, for the order form's cascade. Cached for a day
        // inside the controller; the form only ever sees ids and names.
        Route::get('couriers/pathao/cities', [PathaoLocationController::class, 'cities'])
            ->middleware('admin.permission:orders.view')->name('couriers.pathao.cities');
        Route::get('couriers/pathao/cities/{city}/zones', [PathaoLocationController::class, 'zones'])
            ->middleware('admin.permission:orders.view')->whereNumber('city')->name('couriers.pathao.zones');
        Route::get('couriers/pathao/zones/{zone}/areas', [PathaoLocationController::class, 'areas'])
            ->middleware('admin.permission:orders.view')->whereNumber('zone')->name('couriers.pathao.areas');

        // Taking an order down over the phone, and working the list that comes out of it.
        Route::get('orders', [OrderController::class, 'index'])
            ->middleware('admin.permission:orders.view')->name('orders.index');
        Route::get('orders/create', [OrderController::class, 'create'])
            ->middleware('admin.permission:orders.create')->name('orders.create');
        Route::post('orders', [OrderController::class, 'store'])
            ->middleware('admin.permission:orders.create')->name('orders.store');

        // The picker's own endpoint: the form's filters and its next page, as markup to
        // swap in. It answers to either job that shows the picker: taking an order, and
        // changing one.
        Route::get('orders/products', [OrderController::class, 'products'])
            ->middleware('admin.permission:orders.create,orders.update')->name('orders.products');

        // Printing turns the ticked orders into paper: an invoice sheet, two to an A4 page,
        // and a label sheet, one 75 by 100mm sticker each. Both mark their orders printed
        // as the sheet opens, because opening it is what prints it.
        Route::get('orders/print/invoice', [OrderController::class, 'printInvoice'])
            ->middleware('admin.permission:orders.view')->name('orders.print.invoice');
        Route::get('orders/print/sticker', [OrderController::class, 'printSticker'])
            ->middleware('admin.permission:orders.view')->name('orders.print.sticker');

        // The two quick edits the list makes without opening the form: a line of comment,
        // and a move to another status (which writes its own step in the history).
        Route::post('orders/{order}/comment', [OrderController::class, 'comment'])
            ->middleware('admin.permission:orders.update')->name('orders.comment');
        Route::patch('orders/{order}/status', [OrderController::class, 'changeStatus'])
            ->middleware('admin.permission:orders.update')->name('orders.status');

        // A parcel the courier did not take: book it again, or settle it with the id the
        // courier's own paperwork gave.
        Route::post('orders/{order}/shipment/retry', [OrderController::class, 'retryShipment'])
            ->middleware('admin.permission:orders.update')->name('orders.shipment.retry');
        Route::put('orders/{order}/shipment/tracking', [OrderController::class, 'storeTracking'])
            ->middleware('admin.permission:orders.update')->name('orders.shipment.tracking');
        Route::delete('orders/{order}/shipment', [OrderController::class, 'removeShipment'])
            ->middleware('admin.permission:orders.update')->name('orders.shipment.remove');

        // A whole page at a time. Both are POST: a bulk write is not a page address, and the
        // delete is what the confirmation in front of it is for.
        Route::post('orders/bulk/status', [OrderController::class, 'bulkStatus'])
            ->middleware('admin.permission:orders.update')->name('orders.bulk.status');
        Route::post('orders/bulk/delete', [OrderController::class, 'bulkDelete'])
            ->middleware('admin.permission:orders.delete')->name('orders.bulk.delete');

        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])
            ->middleware('admin.permission:orders.update')->name('orders.edit');
        Route::put('orders/{order}', [OrderController::class, 'update'])
            ->middleware('admin.permission:orders.update')->name('orders.update');
        Route::delete('orders/{order}', [OrderController::class, 'destroy'])
            ->middleware('admin.permission:orders.delete')->name('orders.destroy');

        // Who the shop sells to: the people behind the phone numbers, what each one is
        // worth, and the orders that made them. Read-only, because a number is the
        // identity and every order keeps its own copy of the name and address.
        Route::get('customers', [CustomerController::class, 'index'])
            ->middleware('admin.permission:customers.view')->name('customers.index');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])
            ->whereNumber('customer')
            ->middleware('admin.permission:customers.view')->name('customers.show');

        // The order form asks who the phone number belongs to. It carries the order's own
        // permission rather than the customers module's: it is part of taking an order.
        Route::get('customers/lookup', CustomerLookupController::class)
            ->middleware('admin.permission:orders.create')->name('customers.lookup');
    });
});
