<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Enrolment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PortalController extends Controller
{
    public function profile(Request $r)
    {
        return view('portal.profile');
    }

    public function saveProfile(Request $r)
    {
        $d = $r->validate(['first_name' => 'required|max:100', 'surname' => 'required|max:100', 'mobile' => 'nullable|max:30']);
        $r->user()->forceFill($d + ['name' => trim($d['first_name'].' '.$d['surname'])])->save();

        return back()->with('status', 'Your profile has been updated.');
    }

    public function notifications(Request $r)
    {
        $n = $r->user()->notifications()->latest()->limit(50)->get();
        $r->user()->unreadNotifications->markAsRead();

        return view('portal.notifications', ['items' => $n]);
    }

    public function settings()
    {
        return view('portal.settings');
    }

    public function changePassword(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(10)]]);
        $r->user()->forceFill(['password' => Hash::make($d['password'])])->save();
        Auth::logoutOtherDevices($d['password']);

        return back()->with('status', 'Your password has been changed and other devices have been signed out.');
    }

    public function signOutOthers(Request $r)
    {
        $r->validate(['current_password' => 'required|current_password']);
        Auth::logoutOtherDevices($r->input('current_password'));

        return back()->with('status', 'Other devices have been signed out.');
    }

    public function relationship(Request $r, string $kind)
    {
        $rel = $r->user()->relationships()->where('kind', $kind)->whereIn('status', ['active', 'onboarding'])->firstOrFail();
        $induction = $kind === 'volunteer' ? Enrolment::with('course')->where('user_id', $r->user()->id)->whereHas('course', fn ($q) => $q->where('slug', 'course-1'))->first() : null;

        return view('portal.relationship', ['rel' => $rel, 'kind' => $kind, 'induction' => $induction]);
    }

    public function research(Request $r)
    {
        return view('portal.research', ['subs' => Application::where('user_id', $r->user()->id)->where('kind', 'research')->latest()->get()]);
    }
}
