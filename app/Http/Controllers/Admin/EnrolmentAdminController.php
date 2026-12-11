<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Relationship;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EnrolmentAdminController extends Controller
{
    public function index(Request $r)
    {
        abort_unless($r->user()->isLearningAdmin(), 404);

        return view('admin.enrolments', ['rows' => Enrolment::with('user', 'course', 'certificate')->latest()->paginate(50), 'courses' => Course::orderBy('id')->get()]);
    }

    /** Record an assessment result. Issues a certificate only when the passing mark is met. */
    public function result(Request $r, Enrolment $enrolment)
    {
        abort_unless($r->user()->isLearningAdmin(), 404);
        $d = $r->validate(['score' => 'required|integer|min:0|max:100']);
        abort_unless($enrolment->status === 'active', 403);
        $course = $enrolment->course;

        DB::transaction(function () use ($enrolment, $course, $d, $r) {
            $enrolment->score = $d['score'];
            if ($d['score'] >= $course->passing_mark) {
                $enrolment->fill(['status' => 'completed', 'progress' => 100, 'completed_at' => now()])->save();
                Certificate::firstOrCreate(['enrolment_id' => $enrolment->id], [
                    'user_id' => $enrolment->user_id, 'course_id' => $course->id,
                    'reference' => 'SAYMHA-C'.$course->id.'-'.strtoupper(Str::random(8)), 'issued_at' => now(),
                ]);
                if ($course->slug === 'course-1') {
                    if ($rel = Relationship::with('user')->where('user_id', $enrolment->user_id)->where('kind', 'volunteer')->where('status', 'onboarding')->first()) {
                        \App\Support\Volunteering::tryActivate($rel);
                    }
                }
            } else {
                $enrolment->save();
            }
            DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'action' => 'learning.result', 'subject_type' => 'enrolment', 'subject_id' => $enrolment->id, 'details' => json_encode(['score' => $d['score']]), 'ip' => $r->ip(), 'created_at' => now()]);
        });

        return back()->with('status', 'Result recorded.');
    }

    public function fee(Request $r, Course $course)
    {
        abort_unless($r->user()->isLearningAdmin(), 404);
        $d = $r->validate(['fee_rands' => 'required|integer|min:0|max:100000']);
        $course->update(['fee_cents' => $d['fee_rands'] * 100]);
        DB::table('audit_logs')->insert(['actor_id' => $r->user()->id, 'action' => 'course.fee_changed', 'subject_type' => 'course', 'subject_id' => $course->id, 'details' => json_encode(['fee_rands' => $d['fee_rands']]), 'ip' => $r->ip(), 'created_at' => now()]);

        return back()->with('status', 'Fee updated.');
    }
}
