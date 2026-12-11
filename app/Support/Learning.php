<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\QuizAttempt;
use App\Models\Relationship;
use App\Notifications\CourseCompleted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Self-paced learning: lessons in order, then a quiz, then a certificate. All completion paths end in finish(). */
class Learning
{
    /** @return \Illuminate\Support\Collection<int, Lesson> */
    public static function lessons(Enrolment $e)
    {
        return $e->course->lessons()->where('is_published', true)->get();
    }

    public static function questions(Enrolment $e)
    {
        return $e->course->questions()->where('is_published', true)->get();
    }

    public static function doneIds(Enrolment $e): array
    {
        return $e->completions()->pluck('lesson_id')->all();
    }

    /** The first lesson not yet completed; later lessons stay locked until it is done. */
    public static function nextLesson(Enrolment $e): ?Lesson
    {
        $done = self::doneIds($e);

        return self::lessons($e)->first(fn ($l) => ! in_array($l->id, $done, true));
    }

    public static function lessonsComplete(Enrolment $e): bool
    {
        $lessons = self::lessons($e);

        return $lessons->isNotEmpty() && self::nextLesson($e) === null;
    }

    public static function unlocked(Enrolment $e, Lesson $l): bool
    {
        $done = self::doneIds($e);
        if (in_array($l->id, $done, true)) {
            return true;
        }

        return self::nextLesson($e)?->id === $l->id;
    }

    public static function recalcProgress(Enrolment $e): void
    {
        $lessons = self::lessons($e)->count();
        if ($lessons && $e->status === 'active') {
            $e->update(['progress' => (int) min(99, floor(count(self::doneIds($e)) / $lessons * 100))]);
        }
    }

    public static function completeLesson(Enrolment $e, Lesson $l): void
    {
        abort_unless($e->status === 'active' && $l->course_id === $e->course_id && $l->is_published && self::unlocked($e, $l), 403);
        LessonCompletion::firstOrCreate(['enrolment_id' => $e->id, 'lesson_id' => $l->id], ['completed_at' => now()]);
        self::recalcProgress($e);
        // A course with lessons but no published quiz is complete once every lesson is done.
        if (self::lessonsComplete($e) && self::questions($e)->isEmpty()) {
            self::finish($e, 100);
        }
    }

    /** @return array{score:int, passed:bool, wrong:array} */
    public static function submitQuiz(Enrolment $e, array $answers): array
    {
        abort_unless($e->status === 'active' && self::lessonsComplete($e), 403);
        return DB::transaction(function () use ($e, $answers) {
        Enrolment::whereKey($e->id)->lockForUpdate()->first();   // concurrent submissions cannot beat the daily limit
        $today = QuizAttempt::where('enrolment_id', $e->id)->where('created_at', '>=', now()->startOfDay())->count();
        abort_if($today >= max(1, (int) $e->course->max_attempts_per_day), 429, 'The daily limit of attempts has been reached. Please return tomorrow.');

        $qs = self::questions($e);
        $right = 0;
        $wrong = [];
        foreach ($qs as $q) {
            $chosen = (array) ($answers[$q->id] ?? []);
            $chosen = array_values(array_filter($chosen, fn ($i) => is_numeric($i) && isset($q->options[(int) $i])));
            if ($q->isCorrect($chosen)) {
                $right++;
            } else {
                $wrong[] = $q->id;
            }
        }
        $score = $qs->count() ? (int) round($right / $qs->count() * 100) : 0;
        $passed = $qs->count() > 0 && $score >= $e->course->passing_mark;
        $kept = [];
        foreach ($qs as $q) {
            $kept[$q->id] = array_values(array_map('intval', array_filter((array) ($answers[$q->id] ?? []), 'is_numeric')));
        }
        QuizAttempt::create(['enrolment_id' => $e->id, 'score' => $score, 'passed' => $passed, 'answers' => $kept]);
        $e->update(['score' => max((int) $e->score, $score)]);
        if ($passed) {
            self::finish($e, $score);
        }

        return compact('score', 'passed', 'wrong');
        });
    }

    /** Mark the enrolment complete, issue the certificate once, and clear the volunteer induction step. */
    public static function finish(Enrolment $e, int $score): void
    {
        $e->loadMissing('course', 'user');
        DB::transaction(function () use ($e, $score) {
            Enrolment::whereKey($e->id)->lockForUpdate()->first();
            $e->fill(['status' => 'completed', 'progress' => 100, 'score' => max((int) $e->score, $score), 'completed_at' => now()])->save();
            Certificate::firstOrCreate(['enrolment_id' => $e->id], [
                'user_id' => $e->user_id, 'course_id' => $e->course_id,
                'reference' => 'SAYMHA-C'.$e->course_id.'-'.strtoupper(Str::random(8)), 'issued_at' => now(),
            ]);
            if ($e->course->slug === config('volunteering.induction_slug')) {
                $rel = Relationship::with('user')->where('user_id', $e->user_id)->where('kind', 'volunteer')->where('status', 'onboarding')->first();
                if ($rel) {
                    Volunteering::tryActivate($rel);
                }
            }
        });
        $e->user->notify(new CourseCompleted($e));
    }
}
