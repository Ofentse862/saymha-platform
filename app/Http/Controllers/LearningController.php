<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use Illuminate\Http\Request;

class LearningController extends Controller
{
    public function enrolForm(Request $r, int $n)
    {
        $course = Course::where('slug', 'course-'.$n)->where('is_active', true)->firstOrFail();
        $existing = Enrolment::where('user_id', $r->user()->id)->where('course_id', $course->id)->first();

        return view('portal.enrol', ['course' => $course, 'enrolment' => $existing]);
    }

    public function enrol(Request $r, int $n)
    {
        $course = Course::where('slug', 'course-'.$n)->where('is_active', true)->firstOrFail();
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
        return view('portal.certificates', ['certs' => Certificate::with('course')->where('user_id', $r->user()->id)->whereNull('revoked_at')->get()]);
    }

    /** Public: anyone can confirm that a certificate reference is genuine. */
    public function verify(string $reference)
    {
        $c = Certificate::with('course', 'user')->where('reference', $reference)->first();

        return view('verify-certificate', ['c' => $c]);
    }

    /** Public: confirm that a member number is genuine and current. */
    public function verifyMember(string $number)
    {
        $rel = \App\Models\Relationship::with('user')->where('kind', 'membership')->where('member_number', $number)->first();

        return view('verify-member', ['rel' => $rel]);
    }
}
