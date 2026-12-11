<?php

namespace App\Support;

use App\Models\Application;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Relationship;
use App\Models\User;

/** Volunteer onboarding: the induction and any role-specific requirements must both be complete before activation. */
class Volunteering
{
    public static function inductionCourse(): ?Course
    {
        return Course::where('slug', config('volunteering.induction_slug'))->first();
    }

    public static function inductionEnrolment(User $u): ?Enrolment
    {
        $c = self::inductionCourse();

        return $c ? Enrolment::with('course')->where('user_id', $u->id)->where('course_id', $c->id)->first() : null;
    }

    public static function inductionComplete(User $u): bool
    {
        return self::inductionEnrolment($u)?->status === 'completed';
    }

    /** Move an onboarding volunteer to active only when every mandatory requirement is satisfied. */
    public static function tryActivate(Relationship $rel): bool
    {
        if ($rel->kind !== 'volunteer' || $rel->status !== 'onboarding') {
            return false;
        }
        if (! self::inductionComplete($rel->user) || ! $rel->requirements_cleared_at) {
            return false;
        }
        $rel->update(['status' => 'active']);
        $rel->user->notify(new \App\Notifications\Notice('Your volunteering has been activated', 'The induction and all onboarding requirements are complete. You may now record your contribution hours in My Volunteering.', '/my-saymha/volunteering'));
        Audit::log('volunteer.activated', null, 'relationship', $rel->id);

        return true;
    }

    /** Where this person stands in volunteering, and the steps of the journey. */
    public static function journey(User $u): array
    {
        $rel = $u->relationships()->where('kind', 'volunteer')->first();
        $app = Application::where('user_id', $u->id)->where('kind', 'volunteer')->latest('id')->first();
        $induction = self::inductionEnrolment($u);
        $indDone = $induction?->status === 'completed';
        $onboarding = $rel?->status === 'onboarding';
        $active = $rel?->status === 'active';
        $submitted = $app && $app->submitted_at;
        $inReview = $app && in_array($app->status, ['submitted', 'under_review', 'info_required'], true);

        $stage = match (true) {
            $active => 'active',
            $onboarding => 'onboarding',
            $inReview => 'review',
            $app && $app->status === 'draft' => 'draft',
            $app && $app->status === 'declined' => 'declined',
            $app && $app->status === 'withdrawn' => 'withdrawn',
            default => 'none',
        };

        $st = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'now' : 'todo');
        $steps = [
            ['Application submitted', 'Your volunteer application is recorded under My Applications.', $st((bool) $submitted || (bool) $rel, $stage === 'draft')],
            ['Application review', 'SAYMHA assesses suitability against the requirements of the role.', $st((bool) $rel, $inReview)],
            ['Conditional acceptance', 'Acceptance is subject to completing the mandatory onboarding requirements.', $st((bool) $rel, false)],
            ['Mandatory induction', 'Complete the free course Volunteer Induction and Organisational Practice.', $st($indDone || $active, $onboarding && ! $indDone)],
            ['Additional requirements', 'Role-specific training, safeguarding, confidentiality undertakings and any checks, where the role requires them.', $st($active || ($rel && $rel->requirements_cleared_at), $onboarding && ! $rel->requirements_cleared_at)],
            ['Activation', 'Your placement, responsibilities and access to organisational resources begin.', $st($active, false)],
            ['Ongoing development', 'Further training, support and a record of your placement.', $st(false, $active)],
        ];

        return compact('stage', 'rel', 'app', 'induction', 'steps', 'indDone');
    }
}
