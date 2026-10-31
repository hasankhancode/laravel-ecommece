<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every response.
 *
 * A strict CSP is deliberately absent: the storefront emits inline theme tokens and
 * third-party tracking snippets, so a policy here would either break the page or be
 * so permissive that it adds nothing. Add CSP only together with nonces.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(self)',
        );
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));

        // PHP advertises its version by default; it adds no value to a shopper.
        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains',
            );
        }

        return $response;
    }

    /**
     * A compatibility policy: the storefront and GTM still use inline scripts, so
     * `'unsafe-inline'` stays until nonces are wired through Vite and every tag.
     * External script, frame and connection origins are already locked down.
     */
    private function contentSecurityPolicy(Request $request): string
    {
        $scripts = [
            "'self'",
            "'unsafe-inline'",
            'https://www.googletagmanager.com',
            'https://connect.facebook.net',
            'https://analytics.tiktok.com',
            'https://www.google.com',
            'https://www.gstatic.com',
        ];
        $styles = ["'self'", "'unsafe-inline'", 'https://fonts.googleapis.com'];
        $fonts = ["'self'", 'data:', 'https://fonts.gstatic.com'];
        $images = ["'self'", 'data:', 'blob:', 'https:'];
        $connect = [
            "'self'",
            'https://www.google-analytics.com',
            'https://*.google-analytics.com',
            'https://*.analytics.google.com',
            'https://www.googletagmanager.com',
            'https://connect.facebook.net',
            'https://www.facebook.com',
            'https://analytics.tiktok.com',
            'https://*.tiktok.com',
            'https://www.google.com',
            'https://www.gstatic.com',
        ];

        if ($request->getHost() === 'localhost' || $request->getHost() === '127.0.0.1' || app()->environment('local')) {
            $vite = ['http://localhost:5173', 'http://127.0.0.1:5173', 'http://*:5173'];
            $scripts = [...$scripts, ...$vite];
            $styles = [...$styles, ...$vite];
            $fonts = [...$fonts, ...$vite];
            $images = [...$images, 'http://localhost:8000', 'http://127.0.0.1:8000'];
            $connect = [...$connect, ...$vite, 'ws://localhost:5173', 'ws://127.0.0.1:5173', 'ws://*:5173'];
        }

        $policy = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            'script-src '.implode(' ', $scripts),
            'style-src '.implode(' ', $styles),
            'img-src '.implode(' ', $images),
            'font-src '.implode(' ', $fonts),
            'connect-src '.implode(' ', $connect),
            "frame-src 'self' https://www.googletagmanager.com https://www.facebook.com https://www.google.com",
            "manifest-src 'self'",
            "media-src 'self'",
            "worker-src 'self' blob:",
        ];

        if ($request->isSecure()) {
            $policy[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $policy);
    }
}
