<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\ContributionCertificate;
use App\Models\Lesson;
use App\Support\Learning;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function enrolForm(Request $r, int $n)
    {
        return $this->enrolFormFor($r, Course::where('slug', 'course-'.$n)->where('is_active', true)->firstOrFail());
    }

    public function enrol(Request $r, int $n)
    {
        return $this->enrolFor($r, Course::where('slug', 'course-'.$n)->where('is_active', true)->firstOrFail());
    }

    public function enrolFormBySlug(Request $r, Course $course)
    {
        abort_unless($course->is_active, 404);

        return $this->enrolFormFor($r, $course);
    }

    public function enrolBySlug(Request $r, Course $course)
    {
        abort_unless($course->is_active, 404);

        return $this->enrolFor($r, $course);
    }

    private function enrolFormFor(Request $r, Course $course)
    {
        if (! $course->enrolmentOpen()) {
            return redirect($course->url())->with('status', 'The lessons for this course are still being prepared. Enrolment opens when the first lesson is published.');
        }
        $existing = Enrolment::where('user_id', $r->user()->id)->where('course_id', $course->id)->first();

        return view('portal.enrol', ['course' => $course, 'enrolment' => $existing]);
    }

    private function enrolFor(Request $r, Course $course)
    {
        if (! $course->enrolmentOpen()) {
            return redirect($course->url())->with('status', 'The lessons for this course are still being prepared. Enrolment opens when the first lesson is published.');
        }
        $u = $r->user();
        $e = Enrolment::firstOrNew(['user_id' => $u->id, 'course_id' => $course->id]);
        if (! $e->exists) {
            // Paid courses wait for a confirmed payment. No payment is ever marked paid here.
            $e->status = $course->isFree() ? 'active' : 'pending_payment';
            $e->save();
            if (! $course->isFree()) {
                Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => $course->id, 'amount_cents' => $course->fee_cents, 'status' => 'pending']);
            }
        }

        return redirect('/my-saymha/learning')->with('status', $e->status === 'active' ? 'You are enrolled in '.$course->title.'.' : 'Your place is reserved. It becomes active once payment is confirmed.');
    }

    public function myLearning(Request $r)
    {
        return view('portal.learning', ['enrolments' => Enrolment::with('course', 'certificate')->where('user_id', $r->user()->id)->latest()->get()]);
    }

    public function myCertificates(Request $r)
    {
        return view('portal.certificates', ['certs' => Certificate::with('course')->where('user_id', $r->user()->id)->whereNull('revoked_at')->get(), 'contrib' => ContributionCertificate::where('user_id', $r->user()->id)->whereNull('revoked_at')->get()]);
    }

    private function enrolmentFor(Request $r, Course $course): Enrolment
    {
        return Enrolment::with('course')->where('user_id', $r->user()->id)->where('course_id', $course->id)->firstOrFail();
    }

    /** The course page: lessons in order, progress, and the quiz once every lesson is done. */
    public function course(Request $r, Course $course)
    {
        $e = $this->enrolmentFor($r, $course);
        $lessons = Learning::lessons($e);

        return view('portal.course', [
            'e' => $e, 'course' => $course, 'lessons' => $lessons, 'done' => Learning::doneIds($e), 'next' => Learning::nextLesson($e),
            'quizReady' => Learning::lessonsComplete($e) && Learning::questions($e)->isNotEmpty(), 'attempts' => $e->attempts()->latest('id')->limit(5)->get(),
        ]);
    }

    public function lesson(Request $r, Course $course, Lesson $lesson)
    {
        $e = $this->enrolmentFor($r, $course);
        abort_unless($e->status === 'active' || $e->status === 'completed', 403);
        abort_unless($lesson->course_id === $course->id && $lesson->is_published, 404);
        abort_unless($e->status === 'completed' || Learning::unlocked($e, $lesson), 403, 'Complete the earlier lessons first.');
        $all = Learning::lessons($e)->values();
        $i = $all->search(fn ($l) => $l->id === $lesson->id);

        return view('portal.lesson', ['e' => $e, 'course' => $course, 'lesson' => $lesson, 'prev' => $all[$i - 1] ?? null, 'following' => $all[$i + 1] ?? null, 'done' => in_array($lesson->id, Learning::doneIds($e), true), 'n' => $i + 1, 'total' => $all->count(), 'lessons' => $all, 'doneIds' => Learning::doneIds($e), 'next' => Learning::nextLesson($e), 'quizReady' => Learning::lessonsComplete($e)]);
    }

    public function completeLesson(Request $r, Course $course, Lesson $lesson)
    {
        $e = $this->enrolmentFor($r, $course);
        Learning::completeLesson($e, $lesson);
        $e->refresh();
        if ($e->status === 'completed') {
            return redirect('/my-saymha/learning/'.$course->slug)->with('status', 'Course completed. Your certificate is ready.');
        }
        $next = Learning::nextLesson($e);

        return $next ? redirect('/my-saymha/learning/'.$course->slug.'/lessons/'.$next->id) : redirect('/my-saymha/learning/'.$course->slug.'/quiz')->with('status', 'All lessons are complete. The quiz is next.');
    }

    public function quiz(Request $r, Course $course)
    {
        $e = $this->enrolmentFor($r, $course);
        abort_unless($e->status === 'active' && Learning::lessonsComplete($e), 403, 'Complete every lesson before the quiz.');

        return view('portal.quiz', ['e' => $e, 'course' => $course, 'questions' => Learning::questions($e)]);
    }

    public function submitQuiz(Request $r, Course $course)
    {
        $e = $this->enrolmentFor($r, $course);
        $res = Learning::submitQuiz($e, (array) $r->input('answers', []));
        if ($res['passed']) {
            return redirect('/my-saymha/learning/'.$course->slug)->with('status', 'You passed with '.$res['score'].'%. Your certificate is ready.');
        }

        return redirect('/my-saymha/learning/'.$course->slug.'/quiz')->with('status', 'You scored '.$res['score'].'%. The passing mark is '.$course->passing_mark.'%. You may try again.')->with('wrong', $res['wrong']);
    }

    /** A certificate as a printable page, for the person it was issued to. */
    public function certificate(Request $r, string $reference)
    {
        $c = Certificate::with('course', 'user')->where('reference', $reference)->where('user_id', $r->user()->id)->whereNull('revoked_at')->first();
        if ($c) {
            return view('portal.certificate', ['kind' => 'course', 'c' => $c]);
        }
        $v = ContributionCertificate::with('user')->where('reference', $reference)->where('user_id', $r->user()->id)->whereNull('revoked_at')->firstOrFail();

        return view('portal.certificate', ['kind' => 'contribution', 'c' => $v]);
    }

    /** Public: anyone can confirm that a certificate reference is genuine. */
    public function verify(string $reference)
    {
        $c = Certificate::with('course', 'user')->where('reference', $reference)->first();
        $v = $c ? null : ContributionCertificate::with('user')->where('reference', $reference)->first();

        return view('verify-certificate', ['c' => $c, 'v' => $v]);
    }

    /** Public: confirm that a member number is genuine and current. */
    public function verifyMember(string $number)
    {
        $rel = \App\Models\Relationship::with('user')->where('kind', 'membership')->where('member_number', $number)->first();

        return view('verify-member', ['rel' => $rel]);
    }
}
