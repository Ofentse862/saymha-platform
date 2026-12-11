<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordController extends Controller
{
    public function request(Request $r)
    {
        $r->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($r->only('email'));

        // Same answer whether or not the address exists.
        return back()->with('status', 'If that address is registered, a reset link has been sent.');
    }

    public function form(string $token, Request $r)
    {
        return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function update(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)]]);

        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('status', 'Your password has been changed. Please sign in.')
            : back()->withErrors(['email' => 'This reset link is invalid or has expired.']);
    }
}
