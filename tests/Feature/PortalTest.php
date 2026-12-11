<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_portal_page_renders_for_a_new_account(): void
    {
        $u = User::factory()->create();
        foreach (['/my-saymha', '/my-saymha/profile', '/my-saymha/applications', '/my-saymha/learning', '/my-saymha/certificates', '/my-saymha/notifications', '/my-saymha/settings', '/my-saymha/research'] as $p) {
            $this->actingAs($u)->get($p)->assertOk();
        }
    }

    public function test_dashboard_follows_the_account_holders_own_relationships(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/my-saymha')->assertSee('My Volunteering')->assertDontSee('Payment due')->assertDontSee('R180');
        $this->actingAs($u)->get('/my-saymha/membership')->assertOk()->assertSee('separate')->assertDontSee('Payment due');
        Relationship::create(['user_id' => $u->id, 'kind' => 'membership', 'status' => 'active']);
        $this->actingAs($u)->get('/my-saymha')->assertSee('My Membership');
        $this->actingAs($u)->get('/my-saymha/membership')->assertOk();
    }

    public function test_profile_update_and_password_change_need_current_password(): void
    {
        $u = User::factory()->create(['password' => 'a-long-test-password']);
        $this->actingAs($u)->post('/my-saymha/profile', ['first_name' => 'New', 'surname' => 'Name'])->assertRedirect();
        $this->assertSame('New Name', $u->fresh()->name);
        $this->actingAs($u)->post('/my-saymha/settings/password', ['current_password' => 'wrong', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->post('/my-saymha/settings/password', ['current_password' => 'a-long-test-password', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])->assertSessionHasNoErrors();
    }

    public function test_research_submission_is_reviewed_by_research_editors_and_grants_no_relationship(): void
    {
        $this->seed(RoleSeeder::class);
        $u = User::factory()->create();
        $a = Application::create(['user_id' => $u->id, 'kind' => 'research', 'status' => 'submitted', 'reference' => 'SAY-R-2026-00001', 'data' => ['title' => 'T']]);
        $mem = User::factory()->create();
        $mem->roles()->attach(Role::where('key', 'membership_reviewer')->first());
        $this->actingAs($mem)->post("/admin/applications/{$a->id}/approve")->assertNotFound();
        $ed = User::factory()->create();
        $ed->roles()->attach(Role::where('key', 'research_editor')->first());
        $this->actingAs($ed)->post("/admin/applications/{$a->id}/approve")->assertRedirect();
        $this->assertSame('approved', $a->fresh()->status);
        $this->assertSame(0, Relationship::count());
    }

    public function test_research_submission_requires_an_account(): void
    {
        $this->get('/research/submit')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/research/submit')->assertRedirect('/apply/research');
    }
}
