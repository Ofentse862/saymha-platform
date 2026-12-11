<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SafeRedirect;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Rules\StrongPassword;
use App\Services\Captcha;

class AuthController extends Controller
{
    public function showLogin(Request $r)
    {
        $this->rememberIntent($r);

        return view('auth.login');
    }

    public function showRegister(Request $r)
    {
        $this->rememberIntent($r);

        return view('auth.register');
    }

    public function register(Request $r)
    {
        // At most three accounts per address per hour. Only completed registrations count against the limit.
        $regKey = 'register|'.$r->ip();
        if (RateLimiter::tooManyAttempts($regKey, 3)) {
            return back()->withErrors(['email' => 'Too many accounts have been created from this connection. Please try again in an hour.'])->withInput($r->except('password', 'password_confirmation'));
        }
        $data = $r->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'surname' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', new StrongPassword([$r->input('first_name'), $r->input('surname'), $r->input('email'), strstr((string) $r->input('email'), '@', true) ?: null])],
            'terms' => ['accepted'],
            'privacy' => ['accepted'],
        ], [
            'terms.accepted' => 'You must accept the Terms of Use to create an account.',
            'privacy.accepted' => 'You must acknowledge the Privacy Notice to create an account.',
        ]);
        if (! Captcha::passes($r)) {
            return back()->withErrors(['captcha' => 'Please complete the verification challenge and try again.'])->withInput($r->except('password', 'password_confirmation'));
        }

        $user = User::create([
            'name' => trim($data['first_name'].' '.$data['surname']),
            'first_name' => $data['first_name'],
            'surname' => $data['surname'],
            'email' => strtolower($data['email']),
            'mobile' => $data['mobile'] ?? null,
            'password' => $data['password'],
            'terms_accepted_at' => now(),
        ]);
        RateLimiter::hit($regKey, 3600);
        // Deliberately no role and no relationship: an account is not a membership.
        $this->audit($user, 'account.registered', $r);
        event(new Registered($user));
        Auth::login($user);
        $r->session()->regenerate();

        return redirect()->route('verification.notice');
    }

    public function login(Request $r)
    {
        $cred = $r->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        $key = Str::lower($cred['email']).'|'.$r->ip();

        // A second counter per account defeats guessing spread over many addresses.
        $acct = 'acct|'.Str::lower($cred['email']);
        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($acct, 25)) {
            return back()->withErrors(['email' => 'Too many attempts. Please wait a few minutes and try again.'])->onlyInput('email');
        }

        if (! Auth::attempt(['email' => strtolower($cred['email']), 'password' => $cred['password'], 'status' => 'active'], $r->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($acct, 3600);

            return back()->withErrors(['email' => 'The email address or password is incorrect.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $r->session()->regenerate();
        $r->user()->forceFill(['last_login_at' => now()])->save();
        $this->audit($r->user(), 'account.login', $r);

        $to = SafeRedirect::path($r->session()->pull('intent'));

        return redirect($to);
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    private function rememberIntent(Request $r): void
    {
        if ($r->filled('next')) {
            $r->session()->put('intent', SafeRedirect::path($r->query('next'), ''));
        }
    }

    private function audit(User $u, string $action, Request $r): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $u->id, 'action' => $action, 'ip' => $r->ip(), 'created_at' => now()]);
    }
}
