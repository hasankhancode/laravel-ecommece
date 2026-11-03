<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CanonicalRequests
{
    /**
     * Keep one public address for every page: the application URL. The Laravel entry
     * directory is not a second site, and a trailing slash is not a second page.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // A deployment whose document root sits above public/ exposes the entry
        // directory as /public. It is the same application, not another website.
        if (str_contains($request->getBaseUrl(), '/public')) {
            abort(404);
        }

        $root = rtrim((string) config('app.url'), '/');

        if ($root === '') {
            return $next($request);
        }

        $path = parse_url($request->getRequestUri(), PHP_URL_PATH) ?: '/';
        $normalizedPath = $path === '/' ? '/' : rtrim($path, '/');
        $query = $request->getQueryString();
        $target = $root.$normalizedPath.($query === null ? '' : '?'.$query);

        $current = $request->getSchemeAndHttpHost();
        $safe = $request->isMethod('GET') || $request->isMethod('HEAD');

        if ($current !== $root && app()->environment('production')) {
            return redirect()->away($target, $safe ? 301 : 308);
        }

        if ($safe && $normalizedPath !== $path) {
            return redirect()->away($target, 301);
        }

        return $next($request);
    }
}
