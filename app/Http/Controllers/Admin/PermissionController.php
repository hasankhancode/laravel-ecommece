<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Permission\StorePermissionRequest;
use App\Http\Requests\Admin\Permission\UpdatePermissionRequest;
use App\Models\Permission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionController extends Controller
{
    /**
     * List every permission.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $permissions = Permission::query()
            ->withCount('roles')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('group', 'like', "%{$search}%"),
            ))
            ->orderBy('group')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.permissions.index', [
            'permissions' => $permissions,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for a new permission.
     */
    public function create(): View
    {
        return view('admin.permissions.create', [
            'groups' => $this->groupOptions(),
        ]);
    }

    /**
     * Store a new permission.
     */
    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $permission = Permission::query()->create(
            $request->safe()->only(['name', 'slug', 'group', 'description']),
        );

        return redirect()
            ->route('admin.permissions.index')
            ->with('status', __(':name created.', ['name' => $permission->name]));
    }

    /**
     * Show the form for an existing permission.
     */
    public function edit(Permission $permission): View
    {
        return view('admin.permissions.edit', [
            'permission' => $permission,
            'groups' => $this->groupOptions(),
        ]);
    }

    /**
     * Update an existing permission.
     */
    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $permission->update($request->safe()->only(['name', 'slug', 'group', 'description']));

        return redirect()
            ->route('admin.permissions.index')
            ->with('status', __(':name updated.', ['name' => $permission->name]));
    }

    /**
     * Delete a permission. Roles holding it lose it.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        $name = $permission->name;

        $permission->delete();

        return redirect()
            ->route('admin.permissions.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * The group names already in use, for the form's suggestion list.
     *
     * @return list<string>
     */
    private function groupOptions(): array
    {
        return Permission::query()
            ->whereNotNull('group')
            ->distinct()
            ->orderBy('group')
            ->pluck('group')
            ->all();
    }
}
