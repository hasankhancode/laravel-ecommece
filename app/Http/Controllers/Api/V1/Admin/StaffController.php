<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\SerializesAdminData;
use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffController extends ApiController
{
    use SerializesAdminData;

    public function index(): JsonResponse
    {
        $admins = Admin::query()->with('roles')->orderBy('name')->get();

        return $this->ok($admins->map(fn (Admin $admin): array => $this->adminData($admin))->values()->all());
    }

    public function roles(): JsonResponse
    {
        $roles = Role::query()->with('permissions:id,name,slug,group')->orderBy('name')->get();

        return $this->ok($roles->map(fn (Role $role): array => [
            'id' => $role->getKey(),
            'name' => $role->name,
            'slug' => $role->slug,
            'description' => $role->description,
            'is_super_admin' => $role->isSuperAdmin(),
            'permissions' => $role->permissions->map(fn (Permission $permission): array => [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'slug' => $permission->slug,
                'group' => $permission->group,
            ])->values()->all(),
        ])->values()->all());
    }

    public function permissions(): JsonResponse
    {
        $permissions = Permission::query()->orderBy('group')->orderBy('name')->get();

        return $this->ok($permissions->groupBy(fn (Permission $permission): string => (string) $permission->group)
            ->map(fn ($group, string $name): array => [
                'group' => $name,
                'permissions' => $group->map(fn (Permission $permission): array => [
                    'id' => $permission->getKey(),
                    'name' => $permission->name,
                    'slug' => $permission->slug,
                ])->values()->all(),
            ])->values()->all());
    }

    public function updateRoles(Request $request, Admin $admin): JsonResponse
    {
        $data = $request->validate([
            'role_ids' => ['required', 'array'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $superAdminSlug = config('admin.super_admin_role');
        $superAdminRole = Role::query()->where('slug', $superAdminSlug)->first();
        $losesSuperAdmin = $superAdminRole !== null
            && $admin->roles()->whereKey($superAdminRole->getKey())->exists()
            && ! in_array($superAdminRole->getKey(), $data['role_ids'], true);

        if ($losesSuperAdmin && Role::query()->where('slug', $superAdminSlug)->first()?->admins()->count() <= 1) {
            return $this->message(__('The last super admin must keep that role.'), 422);
        }

        $admin->roles()->sync($data['role_ids']);

        return $this->ok($this->adminData($admin->refresh()));
    }
}
