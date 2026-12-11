<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Enquiry;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Audit;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    /** Every admin action is gated by a permission from config/permissions.php. Anyone without it sees a plain 404. */
    private function need(Request $r, string $permission): void
    {
        abort_unless($r->user()->hasPermission($permission), 404);
    }

    /** Counts come straight from records. Nothing is estimated or invented. */
    public function overview(Request $r)
    {
        $u = $r->user();
        $queue = [];
        foreach (['membership' => 'Membership applications', 'volunteer' => 'Volunteer applications', 'research' => 'Research submissions', 'editorial' => 'Editorial Office submissions', 'fellowship' => 'Fellowship applications'] as $k => $label) {
            if ($u->canReview($k)) {
                $queue[] = [$label.' awaiting review', Application::where('kind', $k)->whereIn('status', ['submitted', 'under_review'])->count(), '/admin/applications?kind='.$k.'&status=submitted'];
            }
        }
        if ($u->hasPermission('volunteers.manage')) {
            $queue[] = ['Volunteer hours awaiting confirmation', VolunteerHour::where('status', 'pending')->count(), '/admin/volunteers/hours'];
            $queue[] = ['Volunteers in onboarding', Relationship::where('kind', 'volunteer')->where('status', 'onboarding')->count(), '/admin/volunteers'];
        }
        if ($u->hasPermission('enquiries.manage')) {
            $queue[] = ['Enquiries awaiting a response', Enquiry::where('status', 'new')->count(), '/admin/enquiries?status=new'];
        }
        if ($u->hasPermission('finance.view')) {
            $queue[] = ['Payments pending', Payment::where('status', 'pending')->count(), '/admin/finance?status=pending'];
            $queue[] = ['Payments failed', Payment::where('status', 'failed')->count(), '/admin/finance?status=failed'];
            $queue[] = ['Memberships expiring within 30 days', Relationship::where('kind', 'membership')->where('status', 'active')->whereBetween('expires_at', [now(), now()->addDays(30)])->count(), '/admin/memberships'];
        }

        return view('admin.overview', [
            'queue' => $queue,
            'apps' => Application::where('status', '!=', 'draft')->selectRaw('kind, status, count(*) n')->groupBy('kind', 'status')->get(),
            'enrolments' => $u->isLearningAdmin() ? Enrolment::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status') : collect(),
            'paid_cents' => $u->hasPermission('finance.view') ? (int) Payment::where('status', 'paid')->sum('amount_cents') : null,
            'users' => $u->hasPermission('users.view') ? User::count() : null,
        ]);
    }

    /** Search across people, application references and payment references. */
    public function search(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $out = ['people' => collect(), 'applications' => collect(), 'payments' => collect(), 'enquiries' => collect()];
        if (mb_strlen($q) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $u = $r->user();
            if ($u->hasPermission('users.view')) {
                $out['people'] = User::where(fn ($w) => $w->where('email', 'like', $like)->orWhere('name', 'like', $like))->limit(15)->get();
            }
            $kinds = array_values(array_filter(\App\Models\Application::KINDS, fn ($k) => $u->canReview($k)));
            $out['applications'] = Application::with('user')->whereIn('kind', $kinds)->where(fn ($w) => $w->where('reference', 'like', $like)->orWhereHas('user', fn ($x) => $x->where('email', 'like', $like)->orWhere('name', 'like', $like)))->limit(15)->get();
            if ($u->hasPermission('finance.view')) {
                $out['payments'] = Payment::where('provider_reference', 'like', $like)->orWhere('payer_email', 'like', $like)->limit(15)->get();
            }
            if ($u->hasPermission('enquiries.manage')) {
                $out['enquiries'] = Enquiry::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('subject', 'like', $like))->limit(15)->get();
            }
        }

        return view('admin.search', $out + ['q' => $q]);
    }

    private function userQuery(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        return User::with('roles', 'relationships')
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('email', 'like', $like)->orWhere('name', 'like', $like)))
            ->when($r->filled('role'), fn ($b) => $b->whereHas('roles', fn ($x) => $x->where('key', $r->query('role'))))
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->when($r->filled('relationship'), fn ($b) => $b->whereHas('relationships', fn ($x) => $x->where('kind', $r->query('relationship'))->where('status', 'active')))
            ->orderByDesc('id');
    }

    public function users(Request $r)
    {
        $this->need($r, 'users.view');

        return view('admin.users', ['users' => $this->userQuery($r)->paginate(40)->withQueryString(), 'roles' => Role::orderBy('id')->get(), 'q' => trim((string) $r->query('q'))]);
    }

    public function usersCsv(Request $r)
    {
        $this->need($r, 'users.manage');
        Audit::log('users.export', $r->user()->id);

        return Csv::download('saymha-accounts', ['ID', 'Name', 'Email', 'Status', 'Roles', 'Relationships', 'Created'], (function () use ($r) {
            foreach ($this->userQuery($r)->lazyById(500) as $u) {
                yield [$u->id, $u->name, $u->email, $u->status, $u->roles->pluck('key')->implode('; '), $u->relationships->map(fn ($x) => $x->kind.':'.$x->status)->implode('; '), $u->created_at?->format('Y-m-d')];
            }
        })());
    }

    /** One person's full record for staff who may see accounts. */
    public function user(Request $r, User $user)
    {
        $this->need($r, 'users.view');
        $user->load('roles', 'relationships');

        return view('admin.user', [
            'u' => $user, 'apps' => Application::where('user_id', $user->id)->latest()->get(),
            'enrolments' => Enrolment::with('course')->where('user_id', $user->id)->get(),
            'payments' => $r->user()->hasPermission('finance.view') ? Payment::where('user_id', $user->id)->latest()->get() : collect(),
            'hours' => VolunteerHour::where('user_id', $user->id)->latest('worked_on')->limit(20)->get(),
            'audit' => $r->user()->hasPermission('audit.view') ? DB::table('audit_logs')->where('subject_type', 'user')->where('subject_id', $user->id)->latest('id')->limit(20)->get() : collect(),
        ]);
    }

    public function setRole(Request $r, User $user)
    {
        $this->need($r, 'users.manage');
        $d = $r->validate(['role' => 'required|exists:roles,key', 'op' => 'required|in:grant,revoke']);
        $role = Role::where('key', $d['role'])->first();
        // Defence in depth: only a holder of every permission may change who holds every permission.
        abort_if($role->key === 'super_admin' && ! $r->user()->hasPermission('*'), 403);
        abort_if($d['op'] === 'revoke' && $user->id === $r->user()->id && $role->key === 'super_admin', 422, 'You cannot remove your own super administrator role.');
        abort_if($d['op'] === 'revoke' && $role->key === 'super_admin' && $role->users()->count() <= 1, 422, 'At least one super administrator must remain.');
        $d['op'] === 'grant' ? $user->roles()->syncWithoutDetaching([$role->id]) : $user->roles()->detach($role->id);
        Audit::log('role.'.$d['op'], $r->user()->id, 'user', $user->id, ['role' => $role->key]);

        return back()->with('status', 'Role updated.');
    }

    public function setStatus(Request $r, User $user)
    {
        $this->need($r, 'users.manage');
        $d = $r->validate(['status' => 'required|in:active,suspended']);
        abort_if($user->id === $r->user()->id, 422, 'You cannot suspend your own account.');
        $user->forceFill(['status' => $d['status']])->save();
        if ($d['status'] === 'suspended') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        Audit::log('user.status', $r->user()->id, 'user', $user->id, $d);

        return back()->with('status', 'Account status updated.');
    }

    public function enquiries(Request $r)
    {
        $this->need($r, 'enquiries.manage');
        $q = trim((string) $r->query('q'));
        $items = Enquiry::query()
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->when($r->filled('kind'), fn ($b) => $b->where('kind', $r->query('kind')))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('subject', 'like', "%$q%")->orWhere('message', 'like', "%$q%")))
            ->latest();
        if ($r->query('export') === 'csv') {
            abort_unless($r->user()->hasPermission('export.applications') || $r->user()->hasPermission('users.manage'), 404);
            Audit::log('enquiries.export', $r->user()->id);

            return Csv::download('saymha-enquiries', ['Date', 'Kind', 'Name', 'Email', 'Organisation', 'Subject', 'Status'], (function () use ($items) {
                foreach ($items->lazyById(500) as $e) {
                    yield [$e->created_at->format('Y-m-d'), $e->kind, $e->name, $e->email, $e->organisation, $e->subject, $e->status];
                }
            })());
        }

        return view('admin.enquiries', ['items' => $items->paginate(40)->withQueryString(), 'q' => $q]);
    }

    public function enquiryStatus(Request $r, Enquiry $enquiry)
    {
        $this->need($r, 'enquiries.manage');
        $d = $r->validate(['status' => 'required|in:new,in_progress,closed']);
        $enquiry->update($d + ['handled_by' => $r->user()->id]);
        Audit::log('enquiry.status', $r->user()->id, 'enquiry', $enquiry->id, $d);

        return back();
    }

    private function paymentQuery(Request $r)
    {
        $q = trim((string) $r->query('q'));

        return Payment::query()
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->when($r->filled('purpose'), fn ($b) => $b->where('purpose', $r->query('purpose')))
            ->when($r->filled('from'), fn ($b) => $b->whereDate('created_at', '>=', $r->query('from')))
            ->when($r->filled('to'), fn ($b) => $b->whereDate('created_at', '<=', $r->query('to')))
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('provider_reference', 'like', "%$q%")->orWhere('payer_name', 'like', "%$q%")->orWhere('payer_email', 'like', "%$q%")))
            ->latest('id');
    }

    public function finance(Request $r)
    {
        $this->need($r, 'finance.view');
        $base = $this->paymentQuery($r);

        return view('admin.finance', ['rows' => (clone $base)->paginate(50)->withQueryString(), 'total' => (int) (clone $base)->where('status', 'paid')->sum('amount_cents') - (int) (clone $base)->sum('refunded_cents')]);
    }

    /** Finance export. Cells that a spreadsheet would run as a formula are neutralised. */
    public function financeCsv(Request $r)
    {
        $this->need($r, 'finance.export');
        Audit::log('finance.export', $r->user()->id);
        $q = $this->paymentQuery($r);

        return Csv::download('saymha-payments', ['Date', 'Payer', 'Purpose', 'Amount (ZAR)', 'Refunded (ZAR)', 'Status', 'Reference'], (function () use ($q) {
            foreach ($q->reorder('id')->lazyById(500) as $p) {
                yield [$p->created_at->format('Y-m-d'), $p->payer_name ?: ($p->user_id ? 'Account #'.$p->user_id : ''), $p->purpose, number_format($p->amount_cents / 100, 2, '.', ''), number_format($p->refunded_cents / 100, 2, '.', ''), $p->status, $p->provider_reference];
            }
        })());
    }

    /**
     * Refund a paid payment through Paystack. The record changes only if Paystack accepts the refund.
     * 'manual' records a refund already made outside the platform (for example a bank transfer).
     */
    public function refund(Request $r, Payment $payment, \App\Services\Paystack $ps)
    {
        $this->need($r, 'finance.refund');
        $d = $r->validate(['amount_rands' => 'nullable|numeric|min:1|max:100000', 'manual' => 'nullable|boolean', 'note' => 'required|string|max:300']);
        $lock = \Illuminate\Support\Facades\Cache::lock('refund:'.$payment->id, 60);
        abort_unless($lock->get(), 429, 'Another refund for this payment is in progress.');
        try {
        $payment->refresh();
        abort_unless($payment->status === 'paid', 422, 'Only a paid payment can be refunded.');
        $cents = isset($d['amount_rands']) ? (int) round($d['amount_rands'] * 100) : $payment->amount_cents - $payment->refunded_cents;
        abort_if($cents < 100 || $cents > $payment->amount_cents - $payment->refunded_cents, 422, 'The refund exceeds what remains refundable.');
        if (! $r->boolean('manual')) {
            abort_unless(\App\Services\Paystack::enabled() && $payment->provider_reference, 422, 'Paystack is not configured. Tick "already refunded outside the platform" to record a manual refund.');
            abort_unless($ps->refund($payment, $cents), 502, 'Paystack did not accept the refund. Nothing has been changed.');
        }
        \App\Support\Refunds::record($payment, $cents, $r->user()->id, $d['note']);
        } finally {
            $lock->release();
        }

        return back()->with('status', 'Refund recorded.');
    }

    /** Memberships with their expiry, for renewals follow-up. */
    public function memberships(Request $r)
    {
        $this->need($r, 'finance.view');
        $rows = Relationship::with('user')->where('kind', 'membership')
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->orderBy('expires_at')->paginate(50)->withQueryString();

        return view('admin.memberships', ['rows' => $rows]);
    }

    public function settings(Request $r)
    {
        $this->need($r, 'settings.manage');

        return view('admin.settings', ['amounts' => Setting::get('sponsor.amounts', [5000, 10000, 25000, 50000, 100000]), 'fee' => \App\Support\Membership::feeRands(), 'quote' => Setting::get('proof.quote', [])]);
    }

    public function saveSettings(Request $r)
    {
        $this->need($r, 'settings.manage');
        $d = $r->validate(['amounts' => 'required|string|max:200']);
        $rands = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,]+/', $d['amounts'])), fn ($v) => $v >= 20 && $v <= 100000)));
        sort($rands);
        abort_if(count($rands) < 1 || count($rands) > 8, 422, 'Enter between one and eight whole-rand amounts of at least R20.');
        Setting::put('sponsor.amounts', array_map(fn ($v) => $v * 100, $rands));
        Audit::log('settings.sponsor_amounts', $r->user()->id, 'setting', 0, ['rands' => $rands]);

        return back()->with('status', 'Contribution amounts updated.');
    }

    public function saveQuote(Request $r)
    {
        $this->need($r, 'settings.manage');
        $d = $r->validate(['text' => 'nullable|string|max:400', 'by' => 'nullable|string|max:150']);
        if (blank($d['text'] ?? null) || blank($d['by'] ?? null)) {
            Setting::put('proof.quote', []);
        } else {
            Setting::put('proof.quote', ['text' => trim($d['text']), 'by' => trim($d['by'])]);
        }
        Audit::log('settings.home_quote', $r->user()->id, 'setting', 0, []);

        return back()->with('status', 'Home page quotation saved.');
    }

    public function saveMembershipFee(Request $r)
    {
        $this->need($r, 'settings.manage');
        $d = $r->validate(['fee_rands' => 'required|integer|min:0|max:10000']);
        Setting::put('membership.fee_cents', $d['fee_rands'] * 100);
        Audit::log('settings.membership_fee', $r->user()->id, 'setting', 0, ['rands' => $d['fee_rands']]);

        return back()->with('status', 'Membership fee updated. It applies to new invoices.');
    }

    public function audit_log(Request $r)
    {
        $this->need($r, 'audit.view');
        $q = DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')->select('audit_logs.*', 'users.email as actor_email')
            ->when($r->filled('action'), fn ($b) => $b->where('audit_logs.action', 'like', $r->query('action').'%'))
            ->when($r->filled('actor'), fn ($b) => $b->where('users.email', 'like', '%'.$r->query('actor').'%'))
            ->orderByDesc('audit_logs.id');
        if ($r->query('export') === 'csv') {
            Audit::log('audit.export', $r->user()->id);

            return Csv::download('saymha-audit-log', ['When', 'Actor', 'Action', 'Subject', 'IP'], (function () use ($q) {
                foreach ($q->limit(20000)->get() as $a) {
                    yield [$a->created_at, $a->actor_email, $a->action, trim(($a->subject_type ?? '').' '.($a->subject_id ?? '')), $a->ip];
                }
            })());
        }

        return view('admin.audit', ['rows' => $q->paginate(100)->withQueryString()]);
    }
}
