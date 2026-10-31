<?php

namespace App\Models;

use App\Notifications\AdminResetPassword;
use Database\Factories\AdminFactory;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'position', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Admin extends Authenticatable implements CanResetPasswordContract
{
    /** @use HasFactory<AdminFactory> */
    use CanResetPassword, HasApiTokens, HasFactory, Notifiable;

    /**
     * The roles resolved for this admin during the current request.
     *
     * @var Collection<int, Role>|null
     */
    protected ?Collection $resolvedRoles = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * The mail a forgotten password arrives as. The broker still makes and throttles the
     * token; only the message is the console's own, so it carries the shop's name.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new AdminResetPassword($token));
    }

    /**
     * The roles granted to this admin.
     *
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * This admin's roles with their permissions, loaded at most once per request.
     *
     * @return Collection<int, Role>
     */
    public function resolvedRoles(): Collection
    {
        return $this->resolvedRoles ??= $this->roles()->with('permissions:id,slug')->get();
    }

    /**
     * Determine whether this admin holds the super admin role.
     */
    public function isSuperAdmin(): bool
    {
        return $this->resolvedRoles()->contains(fn (Role $role): bool => $role->isSuperAdmin());
    }

    /**
     * The permission slugs this admin holds. A super admin resolves to `['*']`.
     *
     * @return list<string>
     */
    public function permissionSlugs(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        return $this->resolvedRoles()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('slug'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Determine whether this admin holds the given permission.
     */
    public function hasPermission(string $slug): bool
    {
        $slugs = $this->permissionSlugs();

        return in_array('*', $slugs, true) || in_array($slug, $slugs, true);
    }
}
