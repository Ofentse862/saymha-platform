<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Extra protection for /admin on top of sign-in, staff role and two-factor:
 *  1. IP allowlist (ADMIN_ALLOWED_IPS); outsiders get the same plain 404 as non-staff.
 *  2. A shorter idle timeout than the public session (ADMIN_IDLE_MINUTES).
 *  3. A second cookie issued after two-factor with SameSite=Strict, so a request started from another
 *     site can never act with the administrator's authority, whatever the session cookie's own setting.
 */
class AdminAccess
{
    public static function cookieName(): string
    {
        return (config('session.secure') ? '__Host-' : '').'saymha_admin';
    }

    public static function token(Request $r): string
    {
        return hash_hmac('sha256', (string) $r->session()->get('admin_gate').'|'.$r->user()->getAuthIdentifier(), (string) config('app.key'));
    }

    public static function issue(Request $r): void
    {
        $r->session()->put('admin_gate', \Illuminate\Support\Str::random(40));
        Cookie::queue(Cookie::make(self::cookieName(), self::token($r), 0, '/', null, (bool) config('session.secure'), true, false, 'strict'));
    }

    public function handle(Request $request, Closure $next)
    {
        $allowed = config('saymha.admin_allowed_ips', []);
        if ($allowed && ! IpUtils::checkIp((string) $request->ip(), $allowed)) {
            abort(404);
        }

        $idle = (int) config('saymha.admin_idle_minutes', 20) * 60;
        $seen = (int) $request->session()->get('admin_seen', 0);
        if ($seen && time() - $seen > $idle) {
            $request->session()->forget(['admin_seen', '2fa_ok']);
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login?next=/admin')->with('status', 'Your administration session ended after a period of inactivity. Please sign in again.');
        }

        if ($request->user() && $request->session()->get('2fa_ok') && config('saymha.require_staff_2fa')) {
            $given = (string) $request->cookie(self::cookieName());
            if (! hash_equals(self::token($request), $given)) {
                if (! $request->isMethodSafe()) {
                    abort(403);
                }
                if ($request->header('Sec-Fetch-Site') === 'cross-site') {
                    return response()->view('admin.continue', ['to' => $request->getRequestUri()])->header('Cache-Control', 'no-store, private');
                }
                $request->session()->forget('2fa_ok');

                return redirect('/two-factor');
            }
        }
        $request->session()->put('admin_seen', time());

        return $next($request);
    }
}
