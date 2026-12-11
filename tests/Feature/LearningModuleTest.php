<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Lesson;
use App\Models\QuizQuestion;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CourseSeeder::class]);
        config(['saymha.require_staff_2fa' => false]);
    }

    private function course(int $lessons = 2, int $questions = 2): Course
    {
        $c = Course::where('slug', 'course-1')->first();
        for ($i = 1; $i <= $lessons; $i++) {
            Lesson::create(['course_id' => $c->id, 'position' => $i, 'title' => "Lesson $i", 'body' => "Body $i **bold** <script>alert(1)</script>", 'is_published' => true]);
        }
        for ($i = 1; $i <= $questions; $i++) {
            QuizQuestion::create(['course_id' => $c->id, 'position' => $i, 'prompt' => "Question $i", 'options' => ['A', 'B', 'C'], 'correct' => [1], 'is_published' => true]);
        }

        return $c;
    }

    private function learner(Course $c, string $status = 'active'): array
    {
        $u = User::factory()->create();
        $e = Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => $status]);

        return [$u, $e];
    }

    public function test_lessons_unlock_in_order_and_markdown_is_sanitised(): void
    {
        $c = $this->course();
        [$u, $e] = $this->learner($c);
        [$l1, $l2] = $c->lessons()->get();
        $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}/lessons/{$l2->id}")->assertForbidden();
        $page = $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}/lessons/{$l1->id}")->assertOk();
        $page->assertSee('<strong>bold</strong>', false);
        $this->assertStringNotContainsString('<script>alert', $page->getContent());
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$l2->id}/complete")->assertForbidden();
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$l1->id}/complete")->assertRedirect("/my-saymha/learning/{$c->slug}/lessons/{$l2->id}");
        $this->assertSame(50, $e->fresh()->progress);
    }

    public function test_quiz_needs_all_lessons_then_passing_issues_certificate_once(): void
    {
        $c = $this->course();
        [$u, $e] = $this->learner($c);
        $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}/quiz")->assertForbidden();
        foreach ($c->lessons()->get() as $l) {
            $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$l->id}/complete");
        }
        $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}/quiz")->assertOk()->assertSee('Question 1');
        $qs = $c->questions()->get();

        // One of two correct = 50%, below the 70% pass mark.
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/quiz", ['answers' => [$qs[0]->id => [1], $qs[1]->id => [0]]])->assertRedirect("/my-saymha/learning/{$c->slug}/quiz");
        $this->assertSame('active', $e->fresh()->status);
        $this->assertSame(0, Certificate::count());

        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/quiz", ['answers' => [$qs[0]->id => [1], $qs[1]->id => [1]]])->assertRedirect("/my-saymha/learning/{$c->slug}");
        $this->assertSame('completed', $e->fresh()->status);
        $this->assertSame(1, Certificate::count());
        $ref = Certificate::first()->reference;
        $this->actingAs($u)->get("/my-saymha/certificates/$ref")->assertOk()->assertSee('Certificate of completion');
        $this->get("/verify/$ref")->assertOk()->assertSee('genuine SAYMHA certificate');
    }

    public function test_certificates_are_private_to_their_owner(): void
    {
        $c = $this->course(1, 0);
        [$u, $e] = $this->learner($c);
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$c->lessons()->first()->id}/complete");
        $ref = Certificate::firstOrFail()->reference;
        $this->actingAs(User::factory()->create())->get("/my-saymha/certificates/$ref")->assertNotFound();
    }

    public function test_daily_attempt_limit_is_enforced(): void
    {
        $c = $this->course(1, 1);
        $c->update(['max_attempts_per_day' => 2]);
        [$u] = $this->learner($c);
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$c->lessons()->first()->id}/complete");
        $q = $c->questions()->first();
        for ($i = 0; $i < 2; $i++) {
            $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/quiz", ['answers' => [$q->id => [0]]]);
        }
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/quiz", ['answers' => [$q->id => [1]]])->assertStatus(429);
    }

    public function test_unpaid_and_foreign_enrolments_cannot_open_lessons(): void
    {
        $c = $this->course();
        [$u] = $this->learner($c, 'pending_payment');
        $l = $c->lessons()->first();
        $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}/lessons/{$l->id}")->assertForbidden();
        $this->actingAs(User::factory()->create())->get("/my-saymha/learning/{$c->slug}")->assertNotFound();
    }

    public function test_passing_the_induction_activates_an_onboarding_volunteer(): void
    {
        $c = $this->course(1, 1);
        [$u] = $this->learner($c);
        Relationship::create(['user_id' => $u->id, 'kind' => 'volunteer', 'status' => 'onboarding', 'requirements_cleared_at' => now()]);
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/lessons/{$c->lessons()->first()->id}/complete");
        $this->actingAs($u)->post("/my-saymha/learning/{$c->slug}/quiz", ['answers' => [$c->questions()->first()->id => [1]]]);
        $this->assertSame('active', $u->relationships()->where('kind', 'volunteer')->first()->status);
    }

    public function test_course_without_content_says_so_and_manual_results_still_work(): void
    {
        $c = Course::where('slug', 'course-1')->first();
        [$u, $e] = $this->learner($c);
        $this->actingAs($u)->get("/my-saymha/learning/{$c->slug}")->assertOk()->assertSee('Course content is being prepared');
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('key', 'learning_admin')->first());
        $this->actingAs($admin)->post("/admin/enrolments/{$e->id}/result", ['score' => 90])->assertRedirect();
        $this->assertSame('completed', $e->fresh()->status);
    }

    public function test_manual_result_is_refused_once_a_course_has_published_lessons(): void
    {
        $c = $this->course(1, 0);
        [, $e] = $this->learner($c);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('key', 'learning_admin')->first());
        $this->actingAs($admin)->post("/admin/enrolments/{$e->id}/result", ['score' => 100])->assertStatus(422);
    }

    public function test_learning_admin_manages_lessons_and_questions(): void
    {
        $c = Course::where('slug', 'course-2')->first();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('key', 'learning_admin')->first());
        $this->actingAs($admin)->get("/admin/courses/{$c->id}")->assertOk();
        $this->actingAs($admin)->post("/admin/courses/{$c->id}/lessons", ['title' => 'Intro', 'body' => 'Text', 'position' => 1, 'is_published' => 1])->assertRedirect();
        $this->assertSame(1, $c->lessons()->count());
        $this->actingAs($admin)->post("/admin/courses/{$c->id}/questions", ['prompt' => 'Q?', 'options' => "One\nTwo\nThree", 'correct' => '2,3', 'position' => 1, 'is_published' => 1])->assertRedirect();
        $this->assertSame([1, 2], $c->questions()->first()->correct);
        $this->actingAs($admin)->post("/admin/courses/{$c->id}/questions", ['prompt' => 'Bad', 'options' => "One\nTwo", 'correct' => '5', 'position' => 2])->assertStatus(422);
        $outsider = User::factory()->create();
        $this->actingAs($outsider)->get("/admin/courses/{$c->id}")->assertNotFound();
    }
}
