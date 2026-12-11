<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** A suspended account loses its session on the very next request, not at its next sign-in. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u && $u->status && $u->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => 'This account is not active.']);
        }

        return $next($request);
    }
}
