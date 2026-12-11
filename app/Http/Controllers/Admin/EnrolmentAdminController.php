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

        $q = trim((string) $r->query('q'));
        $rows = Enrolment::with('user', 'course', 'certificate')
            ->when($r->filled('course'), fn ($b) => $b->where('course_id', (int) $r->query('course')))
            ->when($r->filled('status'), fn ($b) => $b->where('status', $r->query('status')))
            ->when($q !== '', fn ($b) => $b->whereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->latest();
        if ($r->query('export') === 'csv') {
            abort_unless($r->user()->hasPermission('export.learning'), 404);
            \App\Support\Audit::log('learning.export', $r->user()->id);

            return \App\Support\Csv::download('saymha-enrolments', ['Name', 'Email', 'Course', 'Status', 'Progress %', 'Score', 'Completed'], (function () use ($rows) {
                foreach ($rows->lazyById(500) as $e) {
                    yield [$e->user->name, $e->user->email, $e->course->title, $e->status, $e->progress, $e->score, $e->completed_at?->format('Y-m-d')];
                }
            })());
        }

        return view('admin.enrolments', ['rows' => $rows->paginate(50)->withQueryString(), 'courses' => Course::orderBy('id')->withCount(['lessons' => fn ($q) => $q->where('is_published', true)])->get()]);
    }

    /** Record an assessment result. Issues a certificate only when the passing mark is met. */
    public function result(Request $r, Enrolment $enrolment)
    {
        abort_unless($r->user()->isLearningAdmin(), 404);
        $d = $r->validate(['score' => 'required|integer|min:0|max:100']);
        abort_unless($enrolment->status === 'active', 403);
        $course = $enrolment->course;

        // Courses with published lessons are assessed in the platform. A manual result is for courses assessed elsewhere.
        abort_if($course->hasContent(), 422, 'This course is assessed through its lessons and quiz.');
        $enrolment->score = $d['score'];
        if ($d['score'] >= $course->passing_mark) {
            \App\Support\Learning::finish($enrolment, $d['score']);
        } else {
            $enrolment->save();
        }
        \App\Support\Audit::log('learning.result', $r->user()->id, 'enrolment', $enrolment->id, ['score' => $d['score']]);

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
