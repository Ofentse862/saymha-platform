<?php

namespace App\Http\Controllers;

use App\Support\SafeRedirect;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class TwoFactorController extends Controller
{
    public function show(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isStaff(), 404);
        if (! $u->totp_confirmed_at && ! $u->totp_secret) {
            $u->forceFill(['totp_secret' => Totp::secret()])->save();
        }

        return view('auth.two-factor', ['setup' => ! $u->totp_confirmed_at, 'secret' => $u->totp_confirmed_at ? null : $u->totp_secret, 'uri' => $u->totp_confirmed_at ? null : Totp::uri($u->totp_secret, $u->email)]);
    }

    public function verify(Request $r)
    {
        $u = $r->user();
        abort_unless($u->isStaff(), 404);
        $d = $r->validate(['code' => 'required|string|max:10']);
        $key = '2fa|'.$u->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many attempts. Please wait a few minutes.']);
        }
        if (! $u->totp_secret || ! Totp::verify($u->totp_secret, $d['code'])) {
            RateLimiter::hit($key, 300);

            return back()->withErrors(['code' => 'That code is not correct.']);
        }
        RateLimiter::clear($key);
        if (! $u->totp_confirmed_at) {
            $u->forceFill(['totp_confirmed_at' => now()])->save();
        }
        $r->session()->regenerate();
        $r->session()->put('2fa_ok', true);
        \App\Http\Middleware\AdminAccess::issue($r);

        return redirect(SafeRedirect::path($r->session()->pull('url.intended'), '/admin'));
    }
}
