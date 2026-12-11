<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Relationship;
use App\Notifications\ApplicationUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApplicationReviewController extends Controller
{
    private function authorise(Request $r, Application $a): void
    {
        abort_unless($r->user()->canReview($a->kind), 404);
    }

    public function index(Request $r)
    {
        $q = Application::with('user')->where('status', '!=', 'draft')->latest('submitted_at');
        foreach (['membership', 'volunteer', 'research'] as $k) {
        }
        $kinds = array_values(array_filter(['membership', 'volunteer', 'research'], fn ($k) => $r->user()->canReview($k)));
        $q->whereIn('kind', $kinds);
        if ($r->filled('kind')) {
            $q->where('kind', (string) $r->query('kind'));
        }
        if ($r->filled('status')) {
            $q->where('status', (string) $r->query('status'));
        }

        return view('admin.applications', ['apps' => $q->paginate(40)->withQueryString()]);
    }

    public function show(Request $r, Application $application)
    {
        $this->authorise($r, $application);

        return view('admin.application-show', ['a' => $application->load('user'), 'cfg' => config('applications.'.$application->kind), 'events' => $application->events()->with('actor')->orderBy('id')->get()]);
    }

    public function act(Request $r, Application $application, string $action)
    {
        $this->authorise($r, $application);
        $a = $application;
        $me = $r->user();
        $note = trim((string) $r->input('note'));

        DB::transaction(function () use (&$a, $me, $action, $note, $r) {
            // Re-read under a row lock so two reviewers (or a double click) cannot both act on the same state.
            $a = Application::lockForUpdate()->findOrFail($a->id);
            abort_if(in_array($a->status, ['draft', 'withdrawn', 'declined', 'approved'], true) && ! in_array($action, ['note', 'clear_requirements'], true), 403);
            switch ($action) {
                case 'review':
                    $a->update(['status' => 'under_review', 'reviewer_id' => $me->id]);
                    $a->log('under_review', $me->id);
                    break;
                case 'request_info':
                    $r->validate(['note' => 'required|string|max:2000']);
                    $a->update(['status' => 'info_required', 'decision_note' => $note]);
                    $a->log('info_requested', $me->id, $note);
                    $a->user->notify(new ApplicationUpdate($a, 'Further information is needed for your application', $note));
                    break;
                case 'approve':
                    $rel = $a->kind === 'volunteer' ? 'volunteer' : 'membership';
                    if ($a->kind === 'research') {
                        // Acceptance of a submission is not a membership or any other relationship.
                        $a->update(['status' => 'approved', 'decided_by' => $me->id, 'decided_at' => now(), 'decision_note' => $note ?: null]);
                        $a->log('approved', $me->id, $note ?: null);
                        $a->user->notify(new ApplicationUpdate($a, 'Your submission has been accepted', $note ?: null));
                        break;
                    }
                    $a->update(['status' => 'approved', 'decided_by' => $me->id, 'decided_at' => now(), 'decision_note' => $note ?: null]);
                    // Approval never bypasses the compulsory induction (volunteers start as 'onboarding') nor the annual fee (members start as 'awaiting_payment').
                    $existing = Relationship::where('user_id', $a->user_id)->where('kind', $rel)->first();
                    $status = $rel === 'volunteer' ? 'onboarding' : (($existing && $existing->status === 'active') ? 'active' : 'awaiting_payment');
                    $extra = [];
                    if ($rel === 'volunteer') {
                        $dept = config('volunteering.departments.'.$r->input('department').'.name');
                        // Role-specific requirements are cleared at approval unless the coordinator says some apply.
                        $extra = ['approved_at' => now(), 'department' => $dept, 'requirements_cleared_at' => $r->boolean('extra_requirements') ? null : now()];
                    }
                    $relationship = Relationship::updateOrCreate(['user_id' => $a->user_id, 'kind' => $rel], ['category' => $a->category, 'status' => $status, 'approved_by' => $me->id] + $extra);
                    if ($rel === 'membership' && $status === 'awaiting_payment') {
                        \App\Support\Membership::invoice($relationship);
                        $note = trim(($note ? $note.' ' : '').'Your membership is activated once the annual fee of R'.\App\Support\Membership::feeRands().' is paid. Open My Membership to pay.');
                    }
                    if ($rel === 'volunteer' && ($induction = Course::where('slug', 'course-1')->first())) {
                        Enrolment::firstOrCreate(['user_id' => $a->user_id, 'course_id' => $induction->id], ['status' => 'active']);
                    }
                    $a->log('approved', $me->id, $note ?: null);
                    $a->user->notify(new ApplicationUpdate($a, 'Your application has been approved', $note ?: null));
                    break;
                case 'clear_requirements':
                    abort_unless($a->kind === 'volunteer' && $a->status === 'approved', 404);
                    $relationship = Relationship::with('user')->where('user_id', $a->user_id)->where('kind', 'volunteer')->where('status', 'onboarding')->firstOrFail();
                    $relationship->update(['requirements_cleared_at' => now()]);
                    $a->log('requirements_confirmed', $me->id, $note ?: null);
                    $activated = \App\Support\Volunteering::tryActivate($relationship);
                    $a->user->notify(new ApplicationUpdate($a, $activated ? 'Your volunteering has been activated' : 'Your additional requirements have been confirmed', $activated ? 'All onboarding requirements are complete.' : 'Complete the induction course to be activated.'));
                    break;
                case 'decline':
                    $r->validate(['note' => 'required|string|max:2000']);
                    $a->update(['status' => 'declined', 'decided_by' => $me->id, 'decided_at' => now(), 'decision_note' => $note]);
                    $a->log('declined', $me->id, $note);
                    $a->user->notify(new ApplicationUpdate($a, 'A decision has been made on your application', $note));
                    break;
                case 'note':
                    $r->validate(['note' => 'required|string|max:2000']);
                    $a->log('internal_note', $me->id, $note, true);
                    break;
                default:
                    abort(404);
            }
            DB::table('audit_logs')->insert(['actor_id' => $me->id, 'action' => 'application.'.$action, 'subject_type' => 'application', 'subject_id' => $a->id, 'ip' => $r->ip(), 'created_at' => now()]);
        });

        return back()->with('status', 'Done.');
    }

    public function document(Request $r, Application $application, string $field)
    {
        $this->authorise($r, $application);
        $path = ($application->data ?? [])[$field] ?? null;
        abort_unless($path && str_starts_with($path, 'applications/'.$application->id.'/'), 404);

        $base = realpath(storage_path('app/private/applications/'.$application->id));
        $file = realpath(storage_path('app/private/'.$path));
        abort_unless($base && $file && str_starts_with($file, $base.DIRECTORY_SEPARATOR), 404);

        return response()->download($file);
    }
}
