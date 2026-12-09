<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Server-side staff gate. Non-staff get a plain 404 so staff addresses reveal nothing. */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        abort_unless($u && $u->isStaff(), 404);

        if (config('saymha.require_staff_2fa') && (! $u->totp_confirmed_at || ! $request->session()->get('2fa_ok'))) {
            return redirect('/two-factor');
        }

        return $next($request);
    }
}
