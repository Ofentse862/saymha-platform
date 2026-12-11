<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Adds browser-side protections to every response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;
        header_remove('X-Powered-By');
        // Scripts run only from this origin (no inline handlers or scripts). Inline style attributes remain, so style-src keeps 'unsafe-inline'.
        $h->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->is('admin*', 'my-saymha*', 'login', 'register', 'two-factor', 'pay/*', 'payments/*')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
