<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Super admin role
    |--------------------------------------------------------------------------
    |
    | The role with this slug bypasses every permission check. It is created by
    | RolePermissionSeeder, cannot be renamed, and cannot be deleted from the
    | console or emptied of admins by the last account holding it.
    |
    */

    'super_admin_role' => 'super-admin',

    /*
    |--------------------------------------------------------------------------
    | Console Navigation
    |--------------------------------------------------------------------------
    |
    | The sidebar reads this list. "route" makes an item a link; "match" widens
    | the active-route pattern (for example admin.roles.*); "permission" hides
    | the item from admins who do not hold it. An item with neither a route nor
    | children renders dimmed and inert until that module is built.
    |
    */

    'navigation' => [
        [
            'label' => 'Dashboard',
            'route' => 'admin.dashboard',
        ],
        [
            'label' => 'Orders',
            'children' => [
                [
                    'label' => 'All orders',
                    'route' => 'admin.orders.index',
                    'match' => 'admin.orders.index',
                    'permission' => 'orders.view',
                ],
                [
                    'label' => 'New order',
                    'route' => 'admin.orders.create',
                    'match' => 'admin.orders.create',
                    'permission' => 'orders.create',
                ],
            ],
        ],
        [
            'label' => 'Products',
            'children' => [
                [
                    'label' => 'Products',
                    'route' => 'admin.products.index',
                    'match' => 'admin.products.*',
                    'permission' => 'products.view',
                ],
                [
                    'label' => 'Categories',
                    'route' => 'admin.categories.index',
                    'match' => 'admin.categories.*',
                    'permission' => 'categories.view',
                ],
            ],
        ],
        [
            'label' => 'Slider',
            'route' => 'admin.sliders.index',
            'match' => 'admin.sliders.*',
            'permission' => 'sliders.view',
        ],
        [
            'label' => 'Customers',
            'route' => 'admin.customers.index',
            'match' => 'admin.customers.*',
            'permission' => 'customers.view',
        ],
        [
            'label' => 'Coupons',
            'route' => 'admin.coupons.index',
            'match' => 'admin.coupons.*',
            'permission' => 'coupons.view',
        ],
        [
            'label' => 'Settings',
            'children' => [
                [
                    'label' => 'General Settings',
                    'route' => 'admin.settings.general',
                    'match' => 'admin.settings.general*',
                    'permission' => 'settings.view',
                ],
                [
                    'label' => 'Delivery Charge',
                    'route' => 'admin.settings.delivery-areas.index',
                    'match' => 'admin.settings.delivery-areas.*',
                    'permission' => 'settings.view',
                ],
                [
                    'label' => 'Pages',
                    'route' => 'admin.settings.pages.index',
                    'match' => 'admin.settings.pages.*',
                    'permission' => 'settings.view',
                ],
                [
                    'label' => 'Couriers',
                    'route' => 'admin.settings.couriers.index',
                    'match' => 'admin.settings.couriers.*',
                    'permission' => 'couriers.view',
                ],
                [
                    'label' => 'Tracking Integrations',
                    'route' => 'admin.settings.tracking.index',
                    'match' => 'admin.settings.tracking.*',
                    'permission' => 'tracking.view',
                ],
                [
                    'label' => 'Staff',
                    'route' => 'admin.admins.index',
                    'match' => 'admin.admins.*',
                    'permission' => 'staff.view',
                ],
                [
                    'label' => 'Roles',
                    'route' => 'admin.roles.index',
                    'match' => 'admin.roles.*',
                    'permission' => 'roles.view',
                ],
                [
                    'label' => 'Permissions',
                    'route' => 'admin.permissions.index',
                    'match' => 'admin.permissions.*',
                    'permission' => 'permissions.view',
                ],
            ],
        ],
    ],

];
