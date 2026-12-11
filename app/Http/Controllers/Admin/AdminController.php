<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Enquiry;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    private function superOnly(Request $r): void
    {
        abort_unless($r->user()->hasRole('super_admin'), 404);
    }

    private function audit(Request $r, string $action, string $type, int $id, array $details = []): void
    {
        DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'action' => $action, 'subject_type' => $type, 'subject_id' => $id, 'details' => json_encode($details), 'ip' => $r->ip(), 'created_at' => now()]);
    }

    /** Counts come straight from records. Nothing is estimated or invented. */
    public function overview(Request $r)
    {
        return view('admin.overview', [
            'apps' => Application::where('status', '!=', 'draft')->selectRaw('kind, status, count(*) n')->groupBy('kind', 'status')->get(),
            'enrolments' => Enrolment::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'paid_cents' => (int) Payment::where('status', 'paid')->sum('amount_cents'),
            'pending_payments' => Payment::where('status', 'pending')->count(),
            'enquiries_new' => Enquiry::where('status', 'new')->count(),
            'users' => User::count(),
        ]);
    }

    public function users(Request $r)
    {
        $this->superOnly($r);
        $q = trim((string) $r->query('q'));
        $users = User::with('roles', 'relationships')->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('email', 'like', "%$q%")->orWhere('name', 'like', "%$q%")))->orderBy('id', 'desc')->limit(100)->get();

        return view('admin.users', ['users' => $users, 'roles' => Role::orderBy('id')->get(), 'q' => $q]);
    }

    public function setRole(Request $r, User $user)
    {
        $this->superOnly($r);
        $d = $r->validate(['role' => 'required|exists:roles,key', 'op' => 'required|in:grant,revoke']);
        $role = Role::where('key', $d['role'])->first();
        abort_if($d['op'] === 'revoke' && $user->id === $r->user()->id && $role->key === 'super_admin', 422, 'You cannot remove your own super administrator role.');
        $d['op'] === 'grant' ? $user->roles()->syncWithoutDetaching([$role->id]) : $user->roles()->detach($role->id);
        $this->audit($r, 'role.'.$d['op'], 'user', $user->id, ['role' => $role->key]);

        return back()->with('status', 'Role updated.');
    }

    public function setStatus(Request $r, User $user)
    {
        $this->superOnly($r);
        $d = $r->validate(['status' => 'required|in:active,suspended']);
        abort_if($user->id === $r->user()->id, 422, 'You cannot suspend your own account.');
        $user->forceFill(['status' => $d['status']])->save();
        if ($d['status'] === 'suspended') {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        $this->audit($r, 'user.status', 'user', $user->id, $d);

        return back()->with('status', 'Account status updated.');
    }

    public function enquiries(Request $r)
    {
        abort_unless($r->user()->hasRole('super_admin') || $r->user()->hasRole('content_editor'), 404);

        return view('admin.enquiries', ['items' => Enquiry::latest()->paginate(40)]);
    }

    public function enquiryStatus(Request $r, Enquiry $enquiry)
    {
        abort_unless($r->user()->hasRole('super_admin') || $r->user()->hasRole('content_editor'), 404);
        $d = $r->validate(['status' => 'required|in:new,in_progress,closed']);
        $enquiry->update($d + ['handled_by' => $r->user()->id]);
        $this->audit($r, 'enquiry.status', 'enquiry', $enquiry->id, $d);

        return back();
    }

    public function finance(Request $r)
    {
        $this->superOnly($r);

        return view('admin.finance', ['rows' => Payment::latest()->paginate(50)]);
    }

    /** Finance export. Cells that a spreadsheet would run as a formula are neutralised. */
    public function financeCsv(Request $r)
    {
        $this->superOnly($r);
        $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
        DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'action' => 'finance.export', 'ip' => $r->ip(), 'created_at' => now()]);

        return response()->streamDownload(function () use ($safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Payer', 'Purpose', 'Amount (ZAR)', 'Status', 'Reference']);
            Payment::orderBy('id')->chunk(500, function ($rows) use ($out, $safe) {
                foreach ($rows as $p) {
                    fputcsv($out, [$p->created_at->format('Y-m-d'), $safe($p->payer_name ?: ($p->user_id ? 'Account #'.$p->user_id : '')), $p->purpose, number_format($p->amount_cents / 100, 2, '.', ''), $p->status, $p->provider_reference]);
                }
            });
            fclose($out);
        }, 'saymha-payments-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function settings(Request $r)
    {
        $this->superOnly($r);

        return view('admin.settings', ['amounts' => Setting::get('sponsor.amounts', [5000, 10000, 25000, 50000, 100000]), 'fee' => \App\Support\Membership::feeRands()]);
    }

    public function saveSettings(Request $r)
    {
        $this->superOnly($r);
        $d = $r->validate(['amounts' => 'required|string|max:200']);
        $rands = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,]+/', $d['amounts'])), fn ($v) => $v >= 20 && $v <= 100000)));
        sort($rands);
        abort_if(count($rands) < 1 || count($rands) > 8, 422, 'Enter between one and eight whole-rand amounts of at least R20.');
        Setting::put('sponsor.amounts', array_map(fn ($v) => $v * 100, $rands));
        $this->audit($r, 'settings.sponsor_amounts', 'setting', 0, ['rands' => $rands]);

        return back()->with('status', 'Contribution amounts updated.');
    }

    public function saveMembershipFee(Request $r)
    {
        $this->superOnly($r);
        $d = $r->validate(['fee_rands' => 'required|integer|min:0|max:10000']);
        Setting::put('membership.fee_cents', $d['fee_rands'] * 100);
        $this->audit($r, 'settings.membership_fee', 'setting', 0, ['rands' => $d['fee_rands']]);

        return back()->with('status', 'Membership fee updated. It applies to new invoices.');
    }

    public function audit_log(Request $r)
    {
        $this->superOnly($r);

        return view('admin.audit', ['rows' => DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')->select('audit_logs.*', 'users.email as actor_email')->orderByDesc('audit_logs.id')->paginate(100)]);
    }
}
