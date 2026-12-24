<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the security headers to every response, errors and API included.
 *
 * Everything the pages load is self-hosted, and Alpine runs in its CSP build,
 * so neither 'unsafe-inline' nor 'unsafe-eval' is needed. Keep it that way: no
 * inline scripts, style attributes or third-party assets in the views.
 *
 * If Nginx sends a policy as well, browsers enforce both. See
 * docs/deployment.md for a vhost that only covers static files.
 */
class SecurityHeaders
{
    private const INDEXABLE = ['home', 'status', 'sitemap'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self'",
            "font-src 'self'",
            "img-src 'self' data:",
            "connect-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);

        $headers = [
            'Content-Security-Policy' => $csp,
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(), payment=(), usb=()',
            'X-XSS-Protection' => '0',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        // Only advertise HSTS over a secure connection (RFC 6797).
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains; preload';
        }

        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        // Only the public pages belong in search results.
        if (! $request->routeIs(self::INDEXABLE) || ! $response->isOk()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // Remove fingerprinting headers where present.
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        return $response;
    }
}
