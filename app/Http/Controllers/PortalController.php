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
        $n = $r->user()->notifications()->latest()->paginate(30);
        $unread = $r->user()->unreadNotifications()->pluck('id')->all();
        $r->user()->unreadNotifications()->update(['read_at' => now()]);

        return view('portal.notifications', ['items' => $n, 'unread' => $unread]);
    }

    public function settings()
    {
        return view('portal.settings');
    }

    public function changePassword(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', new \App\Rules\StrongPassword([$r->user()?->email, $r->user()?->first_name, $r->user()?->surname])]]);
        $r->user()->forceFill(['password' => Hash::make($d['password'])])->save();
        $this->dropOtherSessions($r);

        return back()->with('status', 'Your password has been changed and other devices have been signed out.');
    }

    public function signOutOthers(Request $r)
    {
        $r->validate(['current_password' => 'required|current_password']);
        $this->dropOtherSessions($r);

        return back()->with('status', 'Other devices have been signed out.');
    }

    /** Removes every other server-side session and any remember-me token for this account. */
    private function dropOtherSessions(Request $r): void
    {
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $r->user()->id)->where('id', '!=', $r->session()->getId())->delete();
        $r->user()->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->save();
    }

    public function dashboard(Request $r)
    {
        $u = $r->user();

        return view('portal.dashboard', [
            'u' => $u,
            'vol' => \App\Support\Volunteering::journey($u),
            'mrel' => $u->relationships()->where('kind', 'membership')->first(),
            'mapp' => Application::where('user_id', $u->id)->where('kind', 'membership')->whereIn('status', Application::OPEN)->latest('id')->first(),
            'enrolments' => Enrolment::with('course')->where('user_id', $u->id)->latest()->get(),
            'applications' => Application::where('user_id', $u->id)->where('status', '!=', 'draft')->count(),
            'inProgress' => Application::where('user_id', $u->id)->whereIn('status', Application::OPEN)->latest('updated_at')->limit(6)->get(),
            'research' => Application::where('user_id', $u->id)->where('kind', 'research')->count(),
        ]);
    }

    public function volunteering(Request $r)
    {
        return view('portal.volunteering', ['j' => \App\Support\Volunteering::journey($r->user())]);
    }

    public function hours(Request $r)
    {
        $u = $r->user();

        return view('portal.hours', [
            'rows' => \App\Models\VolunteerHour::where('user_id', $u->id)->latest('worked_on')->latest('id')->paginate(25),
            'approved' => (float) \App\Models\VolunteerHour::where('user_id', $u->id)->where('status', 'approved')->sum('hours'),
            'pending' => (float) \App\Models\VolunteerHour::where('user_id', $u->id)->where('status', 'pending')->sum('hours'),
            'active' => $u->holds('volunteer'),
        ]);
    }

    /** Only an active volunteer records hours; a coordinator confirms each entry. */
    public function logHours(Request $r)
    {
        $u = $r->user();
        abort_unless($u->holds('volunteer'), 403, 'Hours are recorded once your volunteering is active.');
        $d = $r->validate(['worked_on' => 'required|date|before_or_equal:today|after:'.now()->subDays(120)->toDateString(), 'hours' => 'required|numeric|min:0.25|max:12', 'activity' => 'required|string|max:500']);
        \Illuminate\Support\Facades\DB::transaction(function () use ($u, $d) {
            \App\Models\User::whereKey($u->id)->lockForUpdate()->first();   // concurrent entries cannot slip past the daily cap
            $day = (float) \App\Models\VolunteerHour::where('user_id', $u->id)->where('worked_on', $d['worked_on'])->whereIn('status', ['pending', 'approved'])->sum('hours');
            abort_if($day + (float) $d['hours'] > 16, 422, 'More than 16 hours cannot be recorded for one day.');
            \App\Models\VolunteerHour::create($d + ['user_id' => $u->id]);
        });

        return back()->with('status', 'Recorded. A coordinator will confirm it.');
    }

    public function deleteHours(Request $r, \App\Models\VolunteerHour $hour)
    {
        abort_unless($hour->user_id === $r->user()->id && $hour->status === 'pending', 403);
        $hour->delete();

        return back()->with('status', 'Entry removed.');
    }

    /** Membership is a separate affiliation: a person who has not applied sees an invitation, never a payment request. */
    public function membership(Request $r)
    {
        $u = $r->user();
        $rel = $u->relationships()->where('kind', 'membership')->whereIn('status', ['active', 'awaiting_payment', 'expired'])->first();
        $app = Application::where('user_id', $u->id)->where('kind', 'membership')->latest('id')->first();

        return view('portal.membership', ['rel' => $rel, 'app' => $app]);
    }

    public function research(Request $r)
    {
        return view('portal.research', ['subs' => Application::where('user_id', $r->user()->id)->where('kind', 'research')->latest()->get()]);
    }

    /** POPIA right of access: everything held about the signed-in person, as one file. */
    public function export(Request $r)
    {
        $u = $r->user();
        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account' => $u->only(['name', 'first_name', 'surname', 'email', 'mobile', 'created_at', 'terms_accepted_at', 'last_login_at']),
            'relationships' => $u->relationships()->get(['kind', 'category', 'status', 'approved_at', 'expires_at']),
            'applications' => Application::where('user_id', $u->id)->get(['reference', 'kind', 'category', 'status', 'data', 'submitted_at', 'decided_at']),
            'enrolments' => Enrolment::with('course:id,title')->where('user_id', $u->id)->get(['course_id', 'status', 'progress', 'score', 'completed_at']),
            'certificates' => \App\Models\Certificate::where('user_id', $u->id)->get(['reference', 'issued_at']),
            'payments' => \App\Models\Payment::where('user_id', $u->id)->get(['purpose', 'amount_cents', 'currency', 'status', 'paid_at', 'provider_reference']),
            'volunteer_hours' => \App\Models\VolunteerHour::where('user_id', $u->id)->get(['worked_on', 'hours', 'activity', 'status']),
            'contribution_certificates' => \App\Models\ContributionCertificate::where('user_id', $u->id)->get(['reference', 'hours', 'period_from', 'period_to', 'issued_at']),
        ];
        \Illuminate\Support\Facades\DB::table('audit_logs')->insert(['actor_id' => $u->id, 'action' => 'account.export', 'ip' => $r->ip(), 'created_at' => now()]);

        return response()->streamDownload(fn () => print(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)), 'my-saymha-data.json', ['Content-Type' => 'application/json']);
    }

    /** POPIA right to deletion. Personal details and uploads go; payment and certificate references stay, without identity. */
    public function deleteAccount(Request $r)
    {
        $u = $r->user();
        abort_if($u->isStaff(), 403, 'Staff accounts are closed by a super administrator.');
        $r->validate(['current_password' => 'required|current_password', 'confirm' => 'required|in:DELETE']);
        $db = \Illuminate\Support\Facades\DB::class;

        $db::transaction(function () use ($u, $r, $db) {
            foreach (Application::where('user_id', $u->id)->get() as $a) {
                \Illuminate\Support\Facades\Storage::disk('local')->deleteDirectory('applications/'.$a->id);
                $a->events()->delete();
                $a->delete();
            }
            $u->relationships()->delete();
            \App\Models\VolunteerHour::where('user_id', $u->id)->delete();
            \App\Models\ContributionCertificate::where('user_id', $u->id)->delete();
            $u->notifications()->delete();
            \App\Models\Payment::where('user_id', $u->id)->update(['payer_name' => null, 'payer_email' => null]);
            $db::table('sessions')->where('user_id', $u->id)->delete();
            $u->forceFill(['name' => 'Deleted account', 'first_name' => null, 'surname' => null, 'mobile' => null, 'google_id' => null, 'email' => 'deleted-'.$u->id.'@invalid.example', 'password' => \Illuminate\Support\Str::random(40), 'remember_token' => null, 'status' => 'closed'])->save();
            $db::table('audit_logs')->insert(['actor_id' => null, 'action' => 'account.deleted', 'subject_type' => 'user', 'subject_id' => $u->id, 'ip' => $r->ip(), 'created_at' => now()]);
        });
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/')->with('status', 'Your account and personal details have been deleted.');
    }

    /** Pay the annual fee for a membership that is awaiting payment or due for renewal. */
    public function renew(Request $r, \App\Services\Paystack $ps)
    {
        $rel = $r->user()->relationships()->where('kind', 'membership')->firstOrFail();
        abort_unless($rel->status === 'awaiting_payment' || \App\Support\Membership::canRenew($rel), 403);
        if (! \App\Services\Paystack::enabled()) {
            return back()->with('status', 'Online payment is temporarily unavailable. Your approval stands, so please try again shortly.');
        }
        $p = \App\Support\Membership::invoice($rel);

        return redirect()->away($ps->initialize($p, $r->user()->email, url('/payments/callback')));
    }

    public function payments(Request $r)
    {
        return view('portal.payments', ['rows' => \App\Models\Payment::where('user_id', $r->user()->id)->latest()->paginate(20)]);
    }

    public function receipt(Request $r, \App\Models\Payment $payment)
    {
        abort_unless($payment->user_id === $r->user()->id && $payment->status === 'paid', 404);

        return view('portal.receipt', ['p' => $payment, 'u' => $r->user()]);
    }

    public function card(Request $r)
    {
        $rel = $r->user()->relationships()->where('kind', 'membership')->where('status', 'active')->whereNotNull('member_number')->firstOrFail();

        return view('portal.member-card', ['rel' => $rel, 'u' => $r->user()]);
    }
}
