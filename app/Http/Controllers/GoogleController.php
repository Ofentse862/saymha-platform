<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

/**
 * Google sign-in. Linking policy:
 *  - known google_id: sign in.
 *  - email matches an account whose own email is already verified, and Google says the email is verified: link, then sign in.
 *  - email matches an unverified local account: refuse (prevents pre-registration takeover).
 *  - no match: new account only after the person accepts the Terms and Privacy Notice.
 * No password is ever shared with SAYMHA by Google. Accounts granted nothing but sign-in.
 */
class GoogleController extends Controller
{
    public function redirect(Request $r)
    {
        if ($r->filled('next')) {
            $r->session()->put('intent', SafeRedirect::path($r->query('next'), ''));
        }

        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback(Request $r)
    {
        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect('/login')->withErrors(['email' => 'Google sign-in could not be completed. Please try again or use your email address.']);
        }

        $raw = $g->user ?? [];
        $email = strtolower((string) $g->getEmail());
        if ($email === '' || ! filter_var($raw['email_verified'] ?? $raw['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return redirect('/login')->withErrors(['email' => 'Your Google account does not provide a verified email address.']);
        }

        $user = User::where('google_id', $g->getId())->first();

        if (! $user) {
            $existing = User::where('email', $email)->first();
            if ($existing) {
                if (! $existing->hasVerifiedEmail()) {
                    return redirect('/login')->withErrors(['email' => 'An account with this email address exists but has not been verified. Sign in with your password and verify it first.']);
                }
                $existing->forceFill(['google_id' => $g->getId()])->save();
                $user = $existing;
                $this->audit($user, 'account.google_linked', $r);
            } else {
                $r->session()->put('google_pending', [
                    'google_id' => $g->getId(), 'email' => $email,
                    'first_name' => $raw['given_name'] ?? '', 'surname' => $raw['family_name'] ?? '',
                ]);

                return redirect()->route('google.confirm');
            }
        }

        return $this->signIn($r, $user);
    }

    public function confirmForm(Request $r)
    {
        abort_unless($r->session()->has('google_pending'), 404);

        return view('auth.google-confirm', ['p' => $r->session()->get('google_pending')]);
    }

    public function confirm(Request $r)
    {
        $p = $r->session()->get('google_pending');
        abort_unless($p, 404);
        $d = $r->validate(['first_name' => 'required|max:100', 'surname' => 'required|max:100', 'terms' => 'accepted', 'privacy' => 'accepted']);

        if (User::where('email', $p['email'])->exists()) {
            $r->session()->forget('google_pending');

            return redirect('/login')->withErrors(['email' => 'An account with this email address already exists. Please sign in.']);
        }
        $user = User::create([
            'name' => trim($d['first_name'].' '.$d['surname']),
            'first_name' => $d['first_name'], 'surname' => $d['surname'],
            'email' => $p['email'], 'password' => Str::random(40), 'terms_accepted_at' => now(),
        ]);
        $user->forceFill(['google_id' => $p['google_id'], 'email_verified_at' => now(), 'status' => 'active'])->save();
        $r->session()->forget('google_pending');
        $this->audit($user, 'account.registered_google', $r);

        return $this->signIn($r, $user);
    }

    private function signIn(Request $r, User $user)
    {
        if ($user->status !== 'active') {
            return redirect('/login')->withErrors(['email' => 'This account is not active.']);
        }
        $intent = $r->session()->pull('intent');
        Auth::login($user);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $this->audit($user, 'account.login_google', $r);

        return redirect(SafeRedirect::path($intent));
    }

    private function audit(User $u, string $action, Request $r): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $u->id, 'action' => $action, 'ip' => $r->ip(), 'created_at' => now()]);
    }
}
