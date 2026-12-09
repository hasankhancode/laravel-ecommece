<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminUser\StoreAdminRequest;
use App\Http\Requests\Admin\AdminUser\UpdateAdminRolesRequest;
use App\Models\Admin;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * List every admin account.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $admins = Admin::query()
            ->with('roles:id,name,slug')
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $group) => $group
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"),
            ))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.admins.index', [
            'admins' => $admins,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for a new staff account.
     */
    public function create(): View
    {
        return view('admin.admins.create', [
            'roles' => $this->roles(),
        ]);
    }

    /**
     * Store a new staff account.
     */
    public function store(StoreAdminRequest $request): RedirectResponse
    {
        $admin = DB::transaction(function () use ($request): Admin {
            $admin = Admin::query()->create(
                $request->safe()->only(['name', 'position', 'email', 'password']),
            );

            $admin->roles()->sync($request->input('roles', []));

            return $admin;
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('status', __(':name added.', ['name' => $admin->name]));
    }

    /**
     * Show the role assignment form for an admin.
     */
    public function edit(Admin $admin): View
    {
        return view('admin.admins.edit', [
            'admin' => $admin->load('roles:id'),
            'roles' => $this->roles(),
        ]);
    }

    /**
     * Assign roles to an admin.
     */
    public function update(UpdateAdminRolesRequest $request, Admin $admin): RedirectResponse
    {
        $roleIds = array_map('intval', (array) $request->input('roles', []));

        if ($message = $this->superAdminLockoutMessage($admin, $roleIds)) {
            throw ValidationException::withMessages(['roles' => $message]);
        }

        DB::transaction(function () use ($admin, $roleIds, $request): void {
            $admin->roles()->sync($roleIds);
            $admin->update(['position' => $request->input('position')]);
        });

        return redirect()
            ->route('admin.admins.index')
            ->with('status', __(':name updated.', ['name' => $admin->name]));
    }

    /**
     * Delete a staff account.
     */
    public function destroy(Admin $admin): RedirectResponse
    {
        if ($admin->is($this->currentAdmin())) {
            return back()->with('error', __('You cannot delete the account you are signed in with.'));
        }

        if ($this->isLastSuperAdmin($admin)) {
            return back()->with('error', __(
                ':name is the last account holding the super admin role. Give that role to somebody else first.',
                ['name' => $admin->name],
            ));
        }

        $name = $admin->name;

        $admin->delete();

        return redirect()
            ->route('admin.admins.index')
            ->with('status', __(':name deleted.', ['name' => $name]));
    }

    /**
     * The roles a staff account can be given.
     *
     * @return Collection<int, Role>
     */
    private function roles(): Collection
    {
        return Role::query()->orderBy('name')->get(['id', 'name', 'description']);
    }

    /**
     * The account making the request.
     */
    private function currentAdmin(): Admin
    {
        $admin = auth('admin')->user();

        abort_unless($admin instanceof Admin, 500);

        return $admin;
    }

    /**
     * Block the last super admin from giving the role away.
     *
     * @param  list<int>  $roleIds
     */
    private function superAdminLockoutMessage(Admin $admin, array $roleIds): ?string
    {
        $superAdminId = $this->superAdminId();

        if ($superAdminId === null
            || in_array($superAdminId, $roleIds, true)
            || ! $admin->roles()->whereKey($superAdminId)->exists()) {
            return null;
        }

        return $this->isLastSuperAdmin($admin)
            ? __('This is the last account holding the super admin role. Give that role to another admin first.')
            : null;
    }

    /**
     * Whether this account is the only one holding the super admin role.
     */
    private function isLastSuperAdmin(Admin $admin): bool
    {
        $superAdminId = $this->superAdminId();

        if ($superAdminId === null || ! $admin->roles()->whereKey($superAdminId)->exists()) {
            return false;
        }

        return ! Admin::query()
            ->whereKeyNot($admin->getKey())
            ->whereHas('roles', fn (Builder $query) => $query->whereKey($superAdminId))
            ->exists();
    }

    /**
     * The id of the super admin role, when it exists.
     */
    private function superAdminId(): ?int
    {
        $id = Role::query()
            ->where('slug', config('admin.super_admin_role'))
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
