<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    /**
     * The permission catalog every console module draws from.
     *
     * @var array<string, list<string>>
     */
    private const CATALOG = [
        'dashboard' => ['view'],
        'orders' => ['view', 'create', 'update', 'delete'],
        'products' => ['view', 'create', 'update', 'delete'],
        'categories' => ['view', 'create', 'update', 'delete'],
        'sliders' => ['view', 'create', 'update', 'delete'],
        'inventory' => ['view', 'update'],
        'customers' => ['view', 'update', 'delete'],
        'coupons' => ['view', 'create', 'update', 'delete'],
        'reports' => ['view'],
        'settings' => ['view', 'update'],
        'couriers' => ['view', 'create', 'update', 'delete'],
        'tracking' => ['view', 'create', 'update', 'delete'],
        'staff' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'permissions' => ['view', 'create', 'update', 'delete'],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::CATALOG as $module => $actions) {
            foreach ($actions as $action) {
                Permission::query()->updateOrCreate(
                    ['slug' => "{$module}.{$action}"],
                    [
                        'name' => Str::headline("{$action} {$module}"),
                        'group' => Str::headline($module),
                    ],
                );
            }
        }

        $superAdmin = Role::query()->updateOrCreate(
            ['slug' => config('admin.super_admin_role')],
            [
                'name' => 'Super admin',
                'description' => 'Full access to every module. Cannot be renamed or deleted from the console.',
            ],
        );

        $superAdmin->permissions()->sync(Permission::query()->pluck('id'));

        $storeManager = Role::query()->updateOrCreate(
            ['slug' => 'store-manager'],
            [
                'name' => 'Store manager',
                'description' => 'Runs the shop day to day. Everything except staff and access control.',
            ],
        );

        $storeManager->permissions()->sync(
            Permission::query()
                ->whereNotIn('group', ['Staff', 'Roles', 'Permissions'])
                ->pluck('id'),
        );

        Admin::query()
            ->doesntHave('roles')
            ->get()
            ->each(fn (Admin $admin) => $admin->roles()->attach($superAdmin));
    }
}
