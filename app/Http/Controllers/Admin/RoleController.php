<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Role\StoreRoleRequest;
use App\Http\Requests\Admin\Role\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RoleController extends Controller
{
    /**
     * List every role.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $roles = Role::query()
            ->withCount(['permissions', 'admins'])
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%"),
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.roles.index', [
            'roles' => $roles,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for a new role.
     */
    public function create(): View
    {
        return view('admin.roles.create', [
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Store a new role.
     */
    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::query()->create($request->safe()->only(['name', 'slug', 'description']));

        $role->permissions()->sync($request->input('permissions', []));

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __(':name created.', ['name' => $role->name]));
    }

    /**
     * Show the form for an existing role.
     */
    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role->load('permissions:id'),
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    /**
     * Update an existing role.
     */
    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            $role->update($request->safe()->only(['name', 'description']));
        } else {
            $role->update($request->safe()->only(['name', 'slug', 'description']));
            $role->permissions()->sync($request->input('permissions', []));
        }

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __(':name updated.', ['name' => $role->name]));
    }

    /**
     * Delete a role.
     */
    public function destroy(Role $role): RedirectResponse
    {
        if ($role->isSuperAdmin()) {
            return back()->with('error', __('The super admin role cannot be deleted.'));
        }

        if ($role->admins()->exists()) {
            return back()->with('error', __(
                ':name is still assigned to an admin. Remove it there first.',
                ['name' => $role->name],
            ));
        }

        $role->delete();

        return redirect()
            ->route('admin.roles.index')
            ->with('status', __(':name deleted.', ['name' => $role->name]));
    }

    /**
     * Every permission, grouped for the picker.
     *
     * @return Collection<string, Collection<int, Permission>>
     */
    private function permissionGroups(): Collection
    {
        return Permission::query()
            ->orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission): string => $permission->group ?? __('Ungrouped'));
    }
}
