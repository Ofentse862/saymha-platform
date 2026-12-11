<?php

namespace Tests\Feature;

use App\Models\ContributionCertificate;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Models\VolunteerRole;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteerOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['saymha.require_staff_2fa' => false]);
    }

    private function user(?string $role = null): User
    {
        $u = User::factory()->create();
        if ($role) {
            $u->roles()->attach(Role::where('key', $role)->first());
        }

        return $u;
    }

    private function volunteer(string $status = 'active'): User
    {
        $u = $this->user();
        Relationship::create(['user_id' => $u->id, 'kind' => 'volunteer', 'status' => $status, 'department' => 'Research and Scholarship']);

        return $u;
    }

    public function test_only_open_roles_appear_publicly(): void
    {
        VolunteerRole::create(['title' => 'Open literature reviewer', 'department' => 'research', 'summary' => 'Review literature.', 'status' => 'open']);
        VolunteerRole::create(['title' => 'Draft role hidden', 'department' => 'research', 'summary' => 'x', 'status' => 'draft']);
        VolunteerRole::create(['title' => 'Closed role hidden', 'department' => 'research', 'summary' => 'x', 'status' => 'closed']);
        VolunteerRole::create(['title' => 'Expired role hidden', 'department' => 'research', 'summary' => 'x', 'status' => 'open', 'closes_on' => now()->subDay()]);
        $this->get('/volunteer/opportunities')->assertOk()->assertSee('Open literature reviewer')->assertDontSee('Draft role hidden')->assertDontSee('Closed role hidden')->assertDontSee('Expired role hidden');
    }

    public function test_coordinator_publishes_a_role_and_others_cannot(): void
    {
        $this->actingAs($this->user('volunteer_coordinator'))->post('/admin/volunteers/roles', ['title' => 'Web support', 'department' => 'technology', 'summary' => 'Help.', 'status' => 'open'])->assertRedirect('/admin/volunteers/roles');
        $this->assertSame(1, VolunteerRole::where('status', 'open')->count());
        $this->actingAs($this->user('content_editor'))->get('/admin/volunteers/roles')->assertNotFound();
    }

    public function test_only_active_volunteers_record_hours_with_sane_limits(): void
    {
        $onboarding = $this->volunteer('onboarding');
        $this->actingAs($onboarding)->post('/my-saymha/volunteering/hours', ['worked_on' => now()->toDateString(), 'hours' => 2, 'activity' => 'x'])->assertForbidden();
        $v = $this->volunteer();
        $ok = ['worked_on' => now()->toDateString(), 'hours' => 2.5, 'activity' => 'Literature search'];
        $this->actingAs($v)->post('/my-saymha/volunteering/hours', $ok)->assertRedirect();
        $this->assertSame(1, VolunteerHour::where('status', 'pending')->count());
        $this->actingAs($v)->post('/my-saymha/volunteering/hours', ['hours' => 20] + $ok)->assertSessionHasErrors('hours');
        $this->actingAs($v)->post('/my-saymha/volunteering/hours', ['worked_on' => now()->addDay()->toDateString()] + $ok)->assertSessionHasErrors('worked_on');
    }

    public function test_coordinator_confirms_hours_and_issues_a_verifiable_certificate(): void
    {
        $v = $this->volunteer();
        $h = VolunteerHour::create(['user_id' => $v->id, 'worked_on' => now()->subDays(3), 'hours' => 4, 'activity' => 'Editing']);
        $c = $this->user('volunteer_coordinator');
        $this->actingAs($c)->post("/admin/volunteers/{$v->id}/certificate", ['from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()])->assertStatus(422);   // nothing confirmed yet
        $this->actingAs($c)->post("/admin/volunteers/hours/{$h->id}/reject", ['note' => ''])->assertSessionHasErrors('note');
        $this->actingAs($c)->post("/admin/volunteers/hours/{$h->id}/approve")->assertRedirect();
        $this->assertSame('approved', $h->fresh()->status);
        $this->actingAs($c)->post("/admin/volunteers/hours/{$h->id}/approve")->assertForbidden();   // decided once

        $this->actingAs($c)->post("/admin/volunteers/{$v->id}/certificate", ['from' => now()->subMonth()->toDateString(), 'to' => now()->toDateString()])->assertRedirect();
        $cert = ContributionCertificate::firstOrFail();
        $this->assertEquals(4, (float) $cert->hours);
        $this->get('/verify/'.$cert->reference)->assertSee('certificate of contribution');
        $this->actingAs($v)->get('/my-saymha/certificates/'.$cert->reference)->assertOk()->assertSee('Certificate of contribution');
        $this->actingAs($c)->post("/admin/volunteers/certificates/{$cert->id}/revoke");
        $this->get('/verify/'.$cert->reference)->assertSee('No valid certificate');
    }

    public function test_onboarding_volunteer_cannot_be_activated_by_hand(): void
    {
        $v = $this->volunteer('onboarding');
        $rel = $v->relationships()->first();
        $this->actingAs($this->user('volunteer_coordinator'))->post("/admin/volunteers/{$rel->id}/status", ['status' => 'active'])->assertStatus(422);
        $this->actingAs($this->user('volunteer_coordinator'))->post("/admin/volunteers/{$rel->id}/status", ['status' => 'suspended'])->assertRedirect();
        $this->assertSame('suspended', $rel->fresh()->status);
    }

    public function test_hours_are_removed_with_the_account(): void
    {
        $v = $this->volunteer();
        VolunteerHour::create(['user_id' => $v->id, 'worked_on' => now(), 'hours' => 1, 'activity' => 'x']);
        $this->actingAs($v)->post('/my-saymha/settings/delete', ['current_password' => 'password', 'confirm' => 'DELETE'])->assertRedirect('/');
        $this->assertSame(0, VolunteerHour::count());
    }
}
