<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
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

    public function test_admin_area_is_invisible_to_visitors_and_ordinary_accounts(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertNotFound();
        $this->actingAs(User::factory()->create())->get('/admin/users')->assertNotFound();
    }

    public function test_overview_shows_real_counts_for_any_staff(): void
    {
        Enquiry::create(['kind' => 'contact', 'name' => 'a', 'email' => 'a@example.test', 'message' => 'm']);
        $this->actingAs($this->staff('content_editor'))->get('/admin')->assertOk()->assertSee('No submitted applications yet');
    }

    public function test_only_super_admin_manages_users_roles_and_settings(): void
    {
        $target = User::factory()->create();
        $this->actingAs($this->staff('membership_reviewer'))->post("/admin/users/{$target->id}/role", ['role' => 'super_admin', 'op' => 'grant'])->assertNotFound();
        $this->assertFalse($target->fresh()->hasRole('super_admin'));

        $sa = $this->staff('super_admin');
        $this->actingAs($sa)->post("/admin/users/{$target->id}/role", ['role' => 'content_editor', 'op' => 'grant'])->assertRedirect();
        $this->assertTrue($target->fresh()->hasRole('content_editor'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'role.grant', 'subject_id' => $target->id]);
        $this->actingAs($sa)->post("/admin/users/{$sa->id}/role", ['role' => 'super_admin', 'op' => 'revoke'])->assertStatus(422);
    }

    public function test_suspended_accounts_cannot_sign_in(): void
    {
        $sa = $this->staff('super_admin');
        $u = User::factory()->create(['password' => 'a-long-test-password']);
        $this->actingAs($sa)->post("/admin/users/{$u->id}/status", ['status' => 'suspended'])->assertRedirect();
        auth()->logout();
        $this->post('/login', ['email' => $u->email, 'password' => 'a-long-test-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sponsor_amounts_are_configurable_and_validated(): void
    {
        $sa = $this->staff('super_admin');
        $this->actingAs($sa)->post('/admin/settings', ['amounts' => '50, 100, 5, 250'])->assertRedirect();
        $this->assertSame([5000, 10000, 25000], Setting::get('sponsor.amounts'));
        $this->actingAs($this->staff('content_editor'))->post('/admin/settings', ['amounts' => '10'])->assertNotFound();
    }

    public function test_enquiry_status_can_be_updated_by_content_editor(): void
    {
        $e = Enquiry::create(['kind' => 'partnership', 'name' => 'a', 'email' => 'a@example.test', 'message' => 'm']);
        $this->actingAs($this->staff('content_editor'))->post("/admin/enquiries/{$e->id}", ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $e->fresh()->status);
    }

    public function test_grant_role_command_requires_verified_account(): void
    {
        $u = User::factory()->unverified()->create(['email' => 'boss@example.test']);
        $this->artisan('saymha:grant-role boss@example.test')->assertFailed();
        $u->markEmailAsVerified();
        $this->artisan('saymha:grant-role boss@example.test')->assertSuccessful();
        $this->assertTrue($u->fresh()->hasRole('super_admin'));
    }
}
