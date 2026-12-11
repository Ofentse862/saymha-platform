<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContributionCertificate;
use App\Models\Relationship;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Models\VolunteerRole;
use App\Notifications\Notice;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Volunteer operations for coordinators: the register, published roles, contribution hours and certificates. */
class VolunteerAdminController extends Controller
{
    private function need(Request $r): void
    {
        abort_unless($r->user()->hasPermission('volunteers.manage'), 404);
    }

    private function register(Request $r)
    {
        $q = trim((string) $r->query('q'));

        return Relationship::with('user')->where('kind', 'volunteer')
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->when($r->filled('department'), fn ($b) => $b->where('department', config('volunteering.departments.'.$r->query('department').'.name', '__none__')))
            ->when($q !== '', fn ($b) => $b->whereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->latest('id');
    }

    public function index(Request $r)
    {
        $this->need($r);
        $rows = $this->register($r)->paginate(40)->withQueryString();
        $hours = VolunteerHour::where('status', 'approved')->whereIn('user_id', $rows->pluck('user_id'))->selectRaw('user_id, sum(hours) h')->groupBy('user_id')->pluck('h', 'user_id');

        return view('admin.volunteers', ['rows' => $rows, 'hours' => $hours]);
    }

    public function csv(Request $r)
    {
        abort_unless($r->user()->hasPermission('export.volunteers'), 404);
        Audit::log('volunteers.export', $r->user()->id);
        $hours = VolunteerHour::where('status', 'approved')->selectRaw('user_id, sum(hours) h')->groupBy('user_id')->pluck('h', 'user_id');

        return Csv::download('saymha-volunteers', ['Name', 'Email', 'Status', 'Area', 'Approved', 'Approved hours'], (function () use ($r, $hours) {
            foreach ($this->register($r)->lazyById(500) as $rel) {
                yield [$rel->user->name, $rel->user->email, $rel->status, $rel->department, $rel->approved_at?->format('Y-m-d'), $hours[$rel->user_id] ?? 0];
            }
        })());
    }

    public function setStatus(Request $r, Relationship $relationship)
    {
        $this->need($r);
        abort_unless($relationship->kind === 'volunteer', 404);
        $d = $r->validate(['status' => 'required|in:active,suspended,exited', 'note' => 'nullable|string|max:500']);
        abort_if($d['status'] === 'active' && $relationship->status === 'onboarding', 422, 'An onboarding volunteer is activated only when every requirement is complete.');
        $relationship->update(['status' => $d['status']]);
        Audit::log('volunteer.status', $r->user()->id, 'relationship', $relationship->id, $d);
        $relationship->user->notify(new Notice('Your volunteering status has changed to '.$d['status'], $d['note'] ?? null, '/my-saymha/volunteering'));

        return back()->with('status', 'Volunteer status updated.');
    }

    // Roles ------------------------------------------------------------------------------------------------

    public function roles(Request $r)
    {
        $this->need($r);

        return view('admin.volunteer-roles', ['roles' => VolunteerRole::latest()->get()]);
    }

    public function roleForm(Request $r, ?VolunteerRole $role = null)
    {
        $this->need($r);

        return view('admin.volunteer-role-form', ['role' => $role]);
    }

    public function roleSave(Request $r, ?VolunteerRole $role = null)
    {
        $this->need($r);
        $d = $r->validate([
            'title' => 'required|max:190', 'department' => 'required|in:'.implode(',', array_keys(config('volunteering.departments'))),
            'summary' => 'required|max:3000', 'requirements' => 'nullable|max:3000', 'commitment' => 'nullable|in:'.implode(',', config('volunteering.commitments')),
            'mode' => 'nullable|in:'.implode(',', config('volunteering.modes')), 'province' => 'nullable|max:60', 'status' => 'required|in:draft,open,closed', 'closes_on' => 'nullable|date',
        ]);
        $role ??= new VolunteerRole(['created_by' => $r->user()->id]);
        $role->fill($d)->save();
        Audit::log('volunteer_role.saved', $r->user()->id, 'volunteer_role', $role->id, ['status' => $d['status']]);

        return redirect('/admin/volunteers/roles')->with('status', 'Role saved.');
    }

    // Hours ------------------------------------------------------------------------------------------------

    public function hours(Request $r)
    {
        $this->need($r);
        $status = $r->query('status', 'pending');
        $rows = VolunteerHour::with('user')->when($status !== 'all', fn ($b) => $b->where('status', $status))->latest('worked_on')->paginate(50)->withQueryString();

        return view('admin.volunteer-hours', ['rows' => $rows, 'status' => $status]);
    }

    public function decideHours(Request $r, VolunteerHour $hour, string $decision)
    {
        $this->need($r);
        abort_unless(in_array($decision, ['approve', 'reject'], true), 404);
        abort_unless($hour->status === 'pending', 403);
        $d = $r->validate(['note' => ($decision === 'reject' ? 'required' : 'nullable').'|string|max:500']);
        $hour->update(['status' => $decision === 'approve' ? 'approved' : 'rejected', 'reviewed_by' => $r->user()->id, 'reviewed_at' => now(), 'review_note' => $d['note'] ?? null]);
        Audit::log('volunteer_hours.'.$decision, $r->user()->id, 'volunteer_hour', $hour->id);
        $hour->user->notify(new Notice($decision === 'approve' ? 'Your volunteer hours were confirmed' : 'Your volunteer hours were not confirmed', ($d['note'] ?? null) ?: ($hour->hours.' hours on '.$hour->worked_on->format('j F Y').'.'), '/my-saymha/volunteering/hours'));

        return back()->with('status', 'Recorded.');
    }

    // Certificates of contribution ---------------------------------------------------------------------------

    public function certificate(Request $r, User $user)
    {
        $this->need($r);
        $rel = Relationship::where('user_id', $user->id)->where('kind', 'volunteer')->firstOrFail();
        $d = $r->validate(['from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
        $q = VolunteerHour::where('user_id', $user->id)->where('status', 'approved')->whereBetween('worked_on', [$d['from'], $d['to']]);
        $total = (float) $q->sum('hours');
        abort_if($total <= 0, 422, 'No confirmed hours fall in that period, so a certificate cannot be issued.');
        $c = ContributionCertificate::create([
            'user_id' => $user->id, 'reference' => 'SAYMHA-V'.$rel->id.'-'.strtoupper(Str::random(8)), 'hours' => $total, 'department' => $rel->department,
            'period_from' => $d['from'], 'period_to' => $d['to'], 'issued_by' => $r->user()->id, 'issued_at' => now(),
        ]);
        Audit::log('volunteer_certificate.issued', $r->user()->id, 'user', $user->id, ['reference' => $c->reference, 'hours' => $total]);
        $user->notify(new Notice('A certificate of contribution has been issued', $total.' confirmed hours are recorded on it.', '/my-saymha/certificates'));

        return back()->with('status', 'Certificate issued: '.$c->reference);
    }

    public function revokeCertificate(Request $r, ContributionCertificate $certificate)
    {
        $this->need($r);
        $certificate->update(['revoked_at' => now()]);
        Audit::log('volunteer_certificate.revoked', $r->user()->id, 'user', $certificate->user_id, ['reference' => $certificate->reference]);

        return back()->with('status', 'Certificate revoked.');
    }
}
