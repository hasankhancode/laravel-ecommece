<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminHasPermission
{
    /**
     * Let the request through when the signed in admin holds any of the given permissions.
     * One slug is the common case; two are for an endpoint two different jobs both need,
     * such as the order form's product picker, which belongs to taking an order and to
     * changing one.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $admin = $request->user('admin') ?? $request->user();

        $allowed = $admin instanceof Admin
            && collect($permissions)->contains(fn (string $permission): bool => $admin->hasPermission($permission));

        if (! $allowed) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
