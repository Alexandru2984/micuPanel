<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // No web group: probes and crawlers must not create sessions.
        then: fn () => Route::group([], __DIR__.'/../routes/public.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted addresses live in config/trustedproxy.php. X-Forwarded-Host
        // and X-Forwarded-Prefix are never honoured: either one would let a
        // client pick the host or path used in password reset links.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->trustHosts(
            at: fn () => ['^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST)).'$'],
            subdomains: false,
        );

        // Global, so API and error responses are covered as well.
        $middleware->append(SecurityHeaders::class);

        // Logs out every other session once the account password changes.
        $middleware->authenticateSessions();

        $middleware->alias([
            'abilities' => CheckAbilities::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
