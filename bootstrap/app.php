<?php

use App\Http\Middleware\CanonicalRequests;
use App\Http\Middleware\EnsureAdminHasPermission;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->append(CanonicalRequests::class);

        $middleware->alias([
            'admin.permission' => EnsureAdminHasPermission::class,
        ]);

        // Advertising pixels set these themselves; Laravel must not try to decrypt them.
        $middleware->encryptCookies(except: ['_fbp', '_fbc', 'ttclid']);

        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('account', 'account/*')
            ? route('frontend.account.login')
            : route('admin.login'));

        $middleware->redirectUsersTo(fn (Request $request): string => $request->is('account', 'account/*')
            ? route('frontend.account.dashboard')
            : route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
