<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ApplicationUpdate;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function staff(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', $role)->first());

        return $u;
    }

    private function fillMembership(User $u): Application
    {
        $this->actingAs($u)->get('/apply/membership')->assertRedirect();
        $a = Application::where('user_id', $u->id)->firstOrFail();
        $steps = [
            1 => ['phone' => '0710000000', 'province' => 'Western Cape', 'city' => 'Cape Town'],
            2 => ['category' => 'Student and Early-Career', 'occupation' => 'Student', 'institution' => 'A University', 'qualification' => 'BSc'],
            3 => [],
            4 => ['interests' => ['Research and Scholarship']],
            5 => ['motivation' => 'To contribute.', 'contribution' => 'Research support.'],
            6 => [],
            7 => ['decl_true' => 1, 'decl_review' => 1, 'decl_popia' => 1],
        ];
        foreach ($steps as $n => $data) {
            $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/$n", $data)->assertRedirect("/my-saymha/applications/{$a->id}/edit/".($n + 1));
        }

        return $a->fresh();
    }

    public function test_full_membership_journey_to_approval_grants_only_membership(): void
    {
        Notification::fake();
        $applicant = User::factory()->create();
        $a = $this->fillMembership($applicant);
        $this->actingAs($applicant)->post("/my-saymha/applications/{$a->id}/submit")->assertRedirect("/my-saymha/applications/{$a->id}");
        $a->refresh();
        $this->assertSame('submitted', $a->status);
        $this->assertMatchesRegularExpression('/^SAY-M-\d{4}-\d{5}$/', $a->reference);
        $this->assertFalse($applicant->holds('membership'));   // submitting is not membership

        $rev = $this->staff('membership_reviewer');
        $this->actingAs($rev)->post("/admin/applications/{$a->id}/review")->assertRedirect();
        $this->actingAs($rev)->post("/admin/applications/{$a->id}/approve", ['note' => 'Welcome.'])->assertRedirect();

        $this->assertSame('approved', $a->fresh()->status);
        $this->assertFalse($applicant->holds('membership'));   // approval opens an invoice; payment activates
        $this->assertSame('awaiting_payment', $applicant->relationships()->where('kind', 'membership')->first()->status);
        $this->assertFalse($applicant->holds('volunteer'));    // separate relationships
        Notification::assertSentTo($applicant, ApplicationUpdate::class);
        $this->assertDatabaseHas('audit_logs', ['action' => 'application.approve', 'subject_id' => $a->id]);
    }

    public function test_cannot_submit_with_missing_required_fields(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/membership');
        $a = Application::first();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/submit")->assertRedirect();
        $this->assertSame('draft', $a->fresh()->status);
    }

    public function test_save_and_return_later_keeps_partial_draft(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/membership');
        $a = Application::first();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/1", ['phone' => '071', 'save_exit' => 1])->assertRedirect('/my-saymha/applications');
        $this->assertSame('071', $a->fresh()->data['phone']);
    }

    public function test_applicants_cannot_see_each_others_applications(): void
    {
        $a = $this->fillMembership(User::factory()->create());
        $other = User::factory()->create();
        $this->actingAs($other)->get("/my-saymha/applications/{$a->id}")->assertNotFound();
        $this->actingAs($other)->get("/my-saymha/applications/{$a->id}/edit/1")->assertNotFound();
        $this->actingAs($other)->post("/my-saymha/applications/{$a->id}/submit")->assertNotFound();
    }

    public function test_non_staff_and_wrong_staff_cannot_review(): void
    {
        $a = $this->fillMembership($applicant = User::factory()->create());
        $this->actingAs($applicant)->post("/my-saymha/applications/{$a->id}/submit");
        $this->actingAs(User::factory()->create())->get('/admin/applications')->assertNotFound();
        $vol = $this->staff('volunteer_coordinator');
        $this->actingAs($vol)->get("/admin/applications/{$a->id}")->assertNotFound();
        $this->actingAs($vol)->post("/admin/applications/{$a->id}/approve")->assertNotFound();
        $this->assertFalse($applicant->holds('membership'));
    }

    public function test_decline_needs_a_reason_and_request_info_reopens_for_applicant(): void
    {
        Notification::fake();
        $applicant = User::factory()->create();
        $a = $this->fillMembership($applicant);
        $this->actingAs($applicant)->post("/my-saymha/applications/{$a->id}/submit");
        $rev = $this->staff('membership_reviewer');

        $this->actingAs($rev)->post("/admin/applications/{$a->id}/decline", ['note' => ''])->assertSessionHasErrors('note');
        $this->actingAs($rev)->post("/admin/applications/{$a->id}/request_info", ['note' => 'Please add your CV.'])->assertRedirect();
        $this->assertSame('info_required', $a->fresh()->status);
        $this->actingAs($applicant)->get("/my-saymha/applications/{$a->id}/edit/1")->assertOk();
        $this->actingAs($applicant)->post("/my-saymha/applications/{$a->id}/submit");
        $this->assertSame('submitted', $a->fresh()->status);
        $this->actingAs($rev)->post("/admin/applications/{$a->id}/decline", ['note' => 'Does not meet criteria.']);
        $this->assertSame('declined', $a->fresh()->status);
        $this->assertFalse($applicant->holds('membership'));
        $this->actingAs($applicant)->get("/my-saymha/applications/{$a->id}/edit/1")->assertForbidden();
    }

    public function test_internal_notes_are_hidden_from_applicant(): void
    {
        $applicant = User::factory()->create();
        $a = $this->fillMembership($applicant);
        $this->actingAs($applicant)->post("/my-saymha/applications/{$a->id}/submit");
        $rev = $this->staff('membership_reviewer');
        $this->actingAs($rev)->post("/admin/applications/{$a->id}/note", ['note' => 'SECRET reviewer opinion']);
        $this->actingAs($applicant)->get("/my-saymha/applications/{$a->id}")->assertOk()->assertDontSee('SECRET');
        $this->actingAs($rev)->get("/admin/applications/{$a->id}")->assertSee('SECRET');
    }

    public function test_unverified_user_cannot_start_an_application(): void
    {
        $u = User::factory()->unverified()->create();
        $this->actingAs($u)->get('/apply/membership')->assertRedirect('/email/verify');
    }

    public function test_cv_upload_is_pdf_only_and_private(): void
    {
        Storage::fake('local');
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/membership');
        $a = Application::first();
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/6", ['cv' => UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('cv');
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/6", ['cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')])->assertRedirect();
        $this->assertNotEmpty($a->fresh()->data['cv']);
        $this->actingAs(User::factory()->create())->get("/admin/applications/{$a->id}/document/cv")->assertNotFound();
    }

    public function test_volunteer_application_is_separate_from_membership(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/volunteer')->assertRedirect();
        $this->assertSame('volunteer', Application::first()->kind);
        $this->assertFalse($u->holds('membership'));
    }
}
