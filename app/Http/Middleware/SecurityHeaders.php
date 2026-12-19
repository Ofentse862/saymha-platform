<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Adds browser-side protections to every response, and cache headers to anonymous public pages. */
class SecurityHeaders
{
    /** Paths whose responses are personal, signed-in, one-off or contain a form token or personal data: never cached by a shared cache. */
    private const PRIVATE_PATHS = ['admin*', 'my-saymha*', 'login', 'register', 'two-factor', 'pay/*', 'payments/*', 'auth/*', 'forgot-password', 'reset-password/*', 'email/*', 'thank-you', 'verify/*', 'verify-member/*', 'search', 'enrol-*', 'apply/*'];

    public function handle(Request $request, Closure $next)
    {
        // One random value per response, available to views as $cspNonce for any inline style or script element.
        $nonce = rtrim(base64_encode(random_bytes(16)), '=');
        app()->instance('csp-nonce', $nonce);
        view()->share('cspNonce', $nonce);

        $response = $next($request);
        $h = $response->headers;
        header_remove('X-Powered-By');
        header_remove('X-XSS-Protection');
        $h->remove('X-XSS-Protection');

        $captcha = $request->is('register');   // the hCaptcha widget is the only third-party content, and only on this page
        $csp = [
            "default-src 'self'",
            "script-src 'self'".($captcha ? ' https://hcaptcha.com https://*.hcaptcha.com' : ''),
            // Element-level styles need the nonce. Style attributes on elements are still permitted (style-src-attr).
            "style-src 'self' 'nonce-{$nonce}'".($captcha ? ' https://hcaptcha.com https://*.hcaptcha.com' : ''),
            "style-src-elem 'self' 'nonce-{$nonce}'".($captcha ? ' https://hcaptcha.com https://*.hcaptcha.com' : ''),
            "style-src-attr 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'".($captcha ? ' https://hcaptcha.com https://*.hcaptcha.com' : ''),
            "frame-src 'self'".($request->is('opportunities/volunteer') ? ' https://docs.google.com' : '').($captcha ? ' https://hcaptcha.com https://*.hcaptcha.com' : ''),
            "worker-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'".($request->is('apply/essay') ? ' https://checkout.paystack.com' : ''),
            "frame-ancestors 'none'",
            'upgrade-insecure-requests',
            'report-uri /csp-report',
        ];
        $h->set('Content-Security-Policy', implode('; ', $csp));
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'DENY');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $h->set('Cross-Origin-Opener-Policy', 'same-origin');
        $h->set('Cross-Origin-Resource-Policy', 'same-origin');
        if (! $captcha && !$request->is('opportunities/volunteer')) {
            $h->set('Cross-Origin-Embedder-Policy', 'require-corp');   // the captcha frame cannot satisfy it, so register is exempt
        }
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        if ($request->is(...self::PRIVATE_PATHS)) {
            $h->set('Cache-Control', 'no-store, private');
        }
        $this->cacheAnonymousPages($request, $response);
        $this->tidyVary($response);

        return $response;
    }

    /** Anonymous, form-free HTML may be held by a shared cache for ten minutes, then served stale while it refreshes. */
    private function cacheAnonymousPages(Request $request, $response): void
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return;
        }
        $sessionCookie = (string) config('session.cookie');
        if ($response->getStatusCode() !== 200 || $request->user() || $request->hasCookie($sessionCookie) || $request->is(...self::PRIVATE_PATHS)) {
            return;
        }
        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }
        $body = method_exists($response, 'getContent') ? (string) $response->getContent() : '';
        if ($body === '' || str_contains($body, 'name="_token"') || str_contains($body, 'csrf-token')) {
            return;
        }
        $response->headers->set('Cache-Control', 'public, max-age=0, s-maxage=600, stale-while-revalidate=86400');
        // The anonymous session started for this request is not needed by a cached copy: do not hand its cookie to a shared cache.
        foreach ($response->headers->getCookies() as $c) {
            $response->headers->removeCookie($c->getName(), $c->getPath(), $c->getDomain());
        }
        $response->headers->set('Vary', 'Cookie');
    }

    /** One Vary header, each field named once. */
    private function tidyVary($response): void
    {
        $values = $response->headers->all('vary');
        if (! $values) {
            return;
        }
        $seen = [];
        foreach ($values as $v) {
            foreach (explode(',', $v) as $f) {
                $f = trim($f);
                if ($f !== '' && ! isset($seen[strtolower($f)])) {
                    $seen[strtolower($f)] = $f;
                }
            }
        }
        $response->headers->set('Vary', implode(', ', $seen));
    }
}
