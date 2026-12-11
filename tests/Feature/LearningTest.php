<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CourseSeeder::class]);
    }

    private function admin(string $role = 'learning_admin'): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', $role)->first());

        return $u;
    }

    public function test_catalogue_matches_the_approved_fees_and_hours(): void
    {
        $this->assertSame(8, Course::where('slug', 'like', 'course-%')->count());   // the original eight; catalogue outlines are tested separately
        $this->assertSame(0, Course::where('slug', 'course-1')->value('fee_cents'));
        $this->assertSame(45000, Course::where('slug', 'course-2')->value('fee_cents'));
        $this->assertSame(65000, Course::where('slug', 'course-8')->value('fee_cents'));
    }

    public function test_logged_out_enrol_goes_to_login_then_back_to_the_course(): void
    {
        $u = User::factory()->create(['password' => 'a-long-test-password']);
        $this->get('/enrol-2')->assertRedirect('/login');
        $this->get('/login?next=/enrol-2')->assertOk();
        $this->post('/login', ['email' => $u->email, 'password' => 'a-long-test-password'])->assertRedirect('/enrol-2');
        $this->actingAs($u)->get('/enrol-2')->assertOk()->assertSee('R450');
    }

    public function test_free_course_activates_and_paid_course_waits_for_payment(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/enrol-4');
        $this->assertSame('active', Enrolment::where('course_id', Course::where('slug', 'course-4')->value('id'))->value('status'));
        $this->actingAs($u)->post('/enrol-2');
        $e = Enrolment::where('course_id', Course::where('slug', 'course-2')->value('id'))->first();
        $this->assertSame('pending_payment', $e->status);
        $p = Payment::first();
        $this->assertSame('pending', $p->status);
        $this->assertSame(45000, $p->amount_cents);
    }

    public function test_pass_issues_certificate_and_fail_does_not(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/enrol-4');
        $e = Enrolment::first();
        $adm = $this->admin();
        $this->actingAs($adm)->post("/admin/enrolments/{$e->id}/result", ['score' => 40]);
        $this->assertSame('active', $e->fresh()->status);
        $this->assertNull($e->fresh()->certificate);
        $this->actingAs($adm)->post("/admin/enrolments/{$e->id}/result", ['score' => 85]);
        $cert = $e->fresh()->certificate;
        $this->assertNotNull($cert);
        $this->get('/verify/'.$cert->reference)->assertOk()->assertSee('genuine');
        $this->get('/verify/NOPE')->assertOk()->assertSee('No valid certificate');
    }

    public function test_only_learning_admins_can_record_results_or_change_fees(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/enrol-4');
        $e = Enrolment::first();
        $this->actingAs($u)->post("/admin/enrolments/{$e->id}/result", ['score' => 99])->assertNotFound();
        $this->actingAs($this->admin('membership_reviewer'))->post('/admin/courses/2/fee', ['fee_rands' => 1])->assertNotFound();
        $this->actingAs($this->admin())->post('/admin/courses/2/fee', ['fee_rands' => 500])->assertRedirect();
        $this->assertSame(50000, Course::find(2)->fee_cents);
    }

    public function test_volunteer_approval_does_not_bypass_induction(): void
    {
        $vol = User::factory()->create();
        $a = Application::create(['user_id' => $vol->id, 'kind' => 'volunteer', 'status' => 'submitted', 'reference' => 'SAY-V-2026-00001', 'data' => []]);
        $coord = $this->admin('volunteer_coordinator');
        $this->actingAs($coord)->post("/admin/applications/{$a->id}/approve")->assertRedirect();
        $this->assertFalse($vol->holds('volunteer'));          // not active yet
        $this->assertTrue($vol->involved('volunteer'));        // onboarding
        $e = Enrolment::where('user_id', $vol->id)->first();
        $this->assertSame('course-1', $e->course->slug);       // induction assigned
        $this->actingAs($this->admin())->post("/admin/enrolments/{$e->id}/result", ['score' => 90]);
        $this->assertTrue($vol->fresh()->holds('volunteer'));  // active after induction
    }

    public function test_signed_in_visitor_clicking_enrol_goes_straight_to_the_course(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/login?next=/enrol-2')->assertRedirect('/enrol-2');
        $this->actingAs($u)->get('/login?next=https://evil.test')->assertRedirect('/my-saymha');
    }
}
