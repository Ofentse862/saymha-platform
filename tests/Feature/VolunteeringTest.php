<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Enrolment;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteeringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CourseSeeder::class]);
        config(['saymha.require_staff_2fa' => false]);
    }

    private function staff(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', $role)->first());

        return $u;
    }

    private function submitted(User $u): Application
    {
        return Application::create(['user_id' => $u->id, 'kind' => 'volunteer', 'status' => 'submitted', 'reference' => 'SAY-V-2026-'.str_pad((string) $u->id, 5, '0', STR_PAD_LEFT), 'data' => []]);
    }

    public function test_public_navigation_has_volunteer_and_no_get_involved(): void
    {
        foreach (['/', '/about', '/participation', '/volunteer'] as $p) {
            $r = $this->get($p)->assertOk();
            $r->assertSee('href="/volunteer"', false)->assertSee('Participation')->assertDontSee('Get Help');
            $this->assertStringNotContainsString('Get involved', $r->getContent());
        }
        $this->get('/volunteering')->assertRedirect('/volunteer');
        foreach (['/volunteer/opportunities', '/volunteer/training', '/youth-participation', '/opportunities'] as $p) {
            $this->get($p)->assertOk();
        }
    }

    public function test_homepage_leads_with_volunteering_and_membership_comes_last(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        // Volunteering is the primary hero action (founder, 11 Dec): it comes before the secondary action, and is the only volunteer-apply button.
        preg_match('~<div class="actions">(.*?)</div>~s', $html, $m);
        $this->assertStringContainsString('class="btn primary" href="/volunteer">Volunteer with SAYMHA', $m[1]);
        $this->assertSame(1, substr_count($html, '>Volunteer with SAYMHA<'));
        $this->assertLessThan(strpos($html, 'class="s mem-home"'), strpos($html, 'class="s sponsorband"'));
        $this->assertLessThan(strpos($html, 'class="s mem-home"'), strpos($html, 'Contribute to the work'));
    }

    public function test_fee_is_not_on_promotional_spots(): void
    {
        foreach (['/', '/participation', '/volunteer', '/volunteer/opportunities', '/about'] as $p) {
            $this->assertStringNotContainsString('R180', $this->get($p)->getContent());
        }
    }

    public function test_one_pillar_framework_is_used_on_home_and_about(): void
    {
        foreach (['/', '/about'] as $p) {
            $this->get($p)->assertSee('Research, Scholarship and Knowledge Development')->assertSee('Youth Leadership, Opportunities and Recognition');
        }
    }

    public function test_volunteer_pages_list_departments_without_inventing_vacancies(): void
    {
        $r = $this->get('/volunteer/opportunities')->assertOk();
        foreach (config('volunteering.departments') as $d) {
            $r->assertSee($d['name']);
        }
        $r->assertSee('not current vacancies');
    }

    public function test_sidebar_puts_volunteering_before_membership(): void
    {
        $u = User::factory()->create();
        $html = $this->actingAs($u)->get('/my-saymha')->getContent();
        $this->assertLessThan(strpos($html, 'My Membership'), strpos($html, 'My Volunteering'));
    }

    public function test_a_new_account_can_apply_to_volunteer_without_membership(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/apply/volunteer?department=research')->assertRedirect();
        $a = Application::where('user_id', $u->id)->first();
        $this->assertSame(['Research and Scholarship'], $a->data['interests']);
        $this->actingAs($u)->get('/my-saymha/volunteering')->assertOk()->assertSee('Continue your application');
        $this->assertFalse($u->holds('membership'));
    }

    public function test_volunteer_is_not_activated_until_induction_is_complete(): void
    {
        $vol = User::factory()->create();
        $a = $this->submitted($vol);
        $this->actingAs($this->staff('volunteer_coordinator'))->post("/admin/applications/{$a->id}/approve", ['department' => 'education'])->assertRedirect();
        $rel = Relationship::where('user_id', $vol->id)->where('kind', 'volunteer')->first();
        $this->assertSame('onboarding', $rel->status);
        $this->assertSame('Education and Programme Development', $rel->department);
        $this->actingAs($vol)->get('/my-saymha/volunteering')->assertOk()->assertSee('Conditionally accepted')->assertSee('Volunteer Induction and Organisational Practice');
        $this->actingAs($vol)->get('/my-saymha')->assertSee('conditionally accepted');
        $this->assertFalse($vol->holds('volunteer'));
        $e = Enrolment::where('user_id', $vol->id)->firstOrFail();
        $this->actingAs($this->staff('learning_admin'))->post("/admin/enrolments/{$e->id}/result", ['score' => 90]);
        $this->assertTrue($vol->fresh()->holds('volunteer'));
    }

    public function test_additional_requirements_also_block_activation(): void
    {
        $vol = User::factory()->create();
        $a = $this->submitted($vol);
        $coord = $this->staff('volunteer_coordinator');
        $this->actingAs($coord)->post("/admin/applications/{$a->id}/approve", ['extra_requirements' => '1'])->assertRedirect();
        $e = Enrolment::where('user_id', $vol->id)->firstOrFail();
        $this->actingAs($this->staff('learning_admin'))->post("/admin/enrolments/{$e->id}/result", ['score' => 95]);
        $this->assertFalse($vol->fresh()->holds('volunteer'));                       // induction done, requirements pending
        $this->actingAs($vol)->get('/my-saymha/volunteering')->assertOk();
        $this->actingAs($coord)->post("/admin/applications/{$a->id}/clear_requirements")->assertRedirect();
        $this->assertTrue($vol->fresh()->holds('volunteer'));
    }

    public function test_requirements_cleared_first_still_wait_for_induction(): void
    {
        $vol = User::factory()->create();
        $a = $this->submitted($vol);
        $coord = $this->staff('volunteer_coordinator');
        $this->actingAs($coord)->post("/admin/applications/{$a->id}/approve", ['extra_requirements' => '1']);
        $this->actingAs($coord)->post("/admin/applications/{$a->id}/clear_requirements");
        $this->assertFalse($vol->fresh()->holds('volunteer'));
        $e = Enrolment::where('user_id', $vol->id)->firstOrFail();
        $this->actingAs($this->staff('learning_admin'))->post("/admin/enrolments/{$e->id}/result", ['score' => 80]);
        $this->assertTrue($vol->fresh()->holds('volunteer'));
    }

    public function test_only_volunteer_coordinators_can_clear_requirements(): void
    {
        $vol = User::factory()->create();
        $a = $this->submitted($vol);
        $this->actingAs($this->staff('volunteer_coordinator'))->post("/admin/applications/{$a->id}/approve", ['extra_requirements' => '1']);
        $this->actingAs($this->staff('membership_reviewer'))->post("/admin/applications/{$a->id}/clear_requirements")->assertNotFound();
        $this->actingAs($vol)->post("/admin/applications/{$a->id}/clear_requirements")->assertNotFound();
    }

    public function test_membership_and_volunteering_are_independent(): void
    {
        $m = User::factory()->create();
        Relationship::create(['user_id' => $m->id, 'kind' => 'membership', 'status' => 'active']);
        $this->assertFalse($m->involved('volunteer'));
        $this->actingAs($m)->get('/my-saymha/volunteering')->assertOk()->assertSee('Apply to volunteer');
        $v = User::factory()->create();
        Relationship::create(['user_id' => $v->id, 'kind' => 'volunteer', 'status' => 'active']);
        $this->assertFalse($v->holds('membership'));
        $this->actingAs($v)->get('/my-saymha/membership')->assertOk()->assertDontSee('Payment due');
        $this->actingAs($v)->get('/my-saymha/membership/card')->assertNotFound();
    }

    public function test_applications_list_names_each_type_and_status(): void
    {
        $u = User::factory()->create();
        $this->submitted($u)->update(['status' => 'approved']);
        $this->actingAs($u)->get('/my-saymha/applications')->assertSee('Volunteering')->assertSee('Conditionally accepted');
    }
}
