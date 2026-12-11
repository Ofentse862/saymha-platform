<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Browser CSP violation reports. No session, no cookies, no CSRF; short and rate limited.
            \Illuminate\Support\Facades\Route::post('/csp-report', \App\Http\Controllers\CspReportController::class)->middleware('throttle:30,1');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectUsersTo(fn (Request $r) => \App\Support\SafeRedirect::path($r->query('next')));
        $middleware->web(replace: [\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class => \App\Http\Middleware\PreventRequestForgery::class]);
        $middleware->preventRequestForgery(except: ['webhooks/paystack', 'csp-report']);
        $middleware->web(append: [\App\Http\Middleware\EnsureAccountActive::class]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\DropMissingPhotos::class]);
        // Trust forwarded headers only from proxies named in TRUSTED_PROXIES (comma separated, or '*' behind a known load balancer).
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ? (env('TRUSTED_PROXIES') === '*' ? '*' : array_map('trim', explode(',', env('TRUSTED_PROXIES')))) : []);
        $middleware->alias(['staff' => \App\Http\Middleware\EnsureStaff::class, 'admin.access' => \App\Http\Middleware\AdminAccess::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
