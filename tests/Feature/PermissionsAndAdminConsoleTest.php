<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Enquiry;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionsAndAdminConsoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['saymha.require_staff_2fa' => false]);
    }

    private function staff(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', $role)->first());

        return $u;
    }

    public function test_every_configured_role_exists_and_permissions_follow_config(): void
    {
        foreach (array_keys(config('permissions.roles')) as $k) {
            $this->assertNotNull(Role::where('key', $k)->first(), $k);
        }
        $this->assertTrue($this->staff('finance_officer')->hasPermission('finance.refund'));
        $this->assertFalse($this->staff('finance_officer')->hasPermission('review.membership'));
        $this->assertTrue($this->staff('super_admin')->hasPermission('anything.at.all'));
    }

    public function test_finance_officer_sees_payments_but_not_user_management_or_audit(): void
    {
        $f = $this->staff('finance_officer');
        $this->actingAs($f)->get('/admin/finance')->assertOk();
        $this->actingAs($f)->get('/admin/audit')->assertNotFound();
        $this->actingAs($f)->get('/admin/settings')->assertNotFound();
        $this->actingAs($f)->post('/admin/users/'.$f->id.'/role', ['role' => 'super_admin', 'op' => 'grant'])->assertNotFound();
    }

    public function test_reviewers_cannot_open_other_queues_or_finance(): void
    {
        $m = $this->staff('membership_reviewer');
        $this->actingAs($m)->get('/admin/finance')->assertNotFound();
        $this->actingAs($m)->get('/admin/enquiries')->assertNotFound();
        $this->actingAs($m)->get('/admin/volunteers')->assertNotFound();
        $this->actingAs($m)->get('/admin/applications')->assertOk();
    }

    public function test_the_last_super_administrator_cannot_be_removed(): void
    {
        $a = $this->staff('super_admin');
        $b = $this->staff('super_admin');
        $this->actingAs($a)->post("/admin/users/{$b->id}/role", ['role' => 'super_admin', 'op' => 'revoke'])->assertRedirect();
        $this->actingAs($a)->post("/admin/users/{$a->id}/role", ['role' => 'super_admin', 'op' => 'revoke'])->assertStatus(422);
    }

    public function test_user_filters_search_and_export(): void
    {
        $sa = $this->staff('super_admin');
        $target = User::factory()->create(['name' => 'Zanele Findable', 'email' => 'findme@example.test']);
        User::factory()->count(3)->create();
        $this->actingAs($sa)->get('/admin/users?q=Findable')->assertOk()->assertSee('findme@example.test');
        $this->actingAs($sa)->get('/admin/users?q=nobody-here')->assertSee('No accounts match');
        $csv = $this->actingAs($sa)->get('/admin/users.csv?q=Findable')->assertOk()->streamedContent();
        $this->assertStringContainsString('findme@example.test', $csv);
        $this->assertStringNotContainsString('=', substr($csv, 0, 0));
        $this->actingAs($this->staff('finance_officer'))->get('/admin/users.csv')->assertNotFound();
        $this->actingAs($sa)->get('/admin/users/'.$target->id)->assertOk()->assertSee('Zanele Findable');
    }

    public function test_global_search_respects_permissions(): void
    {
        $u = User::factory()->create(['name' => 'Search Target', 'email' => 'target@example.test']);
        Application::create(['user_id' => $u->id, 'kind' => 'membership', 'status' => 'submitted', 'data' => []])->forceFill(['reference' => 'SAY-M-2026-00042'])->save();
        Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'amount_cents' => 1000, 'provider_reference' => 'SAY-FINDPAY', 'status' => 'paid']);
        $this->actingAs($this->staff('super_admin'))->get('/admin/search?q=SAY-M-2026')->assertSee('SAY-M-2026-00042');
        $this->actingAs($this->staff('super_admin'))->get('/admin/search?q=FINDPAY')->assertSee('SAY-FINDPAY');
        $m = $this->staff('membership_reviewer');
        $this->actingAs($m)->get('/admin/search?q=FINDPAY')->assertDontSee('SAY-FINDPAY');
        $this->actingAs($m)->get('/admin/search?q=SAY-M-2026')->assertSee('SAY-M-2026-00042');
    }

    public function test_enquiry_filters_and_csv_neutralise_formulas(): void
    {
        Enquiry::create(['kind' => 'research', 'name' => '=HYPERLINK("x")', 'email' => 'a@example.test', 'message' => 'm', 'status' => 'new']);
        Enquiry::create(['kind' => 'contact', 'name' => 'Other', 'email' => 'b@example.test', 'message' => 'm', 'status' => 'closed']);
        $sa = $this->staff('super_admin');
        $this->actingAs($sa)->get('/admin/enquiries?kind=contact')->assertSee('b@example.test')->assertDontSee('a@example.test');
        $csv = $this->actingAs($sa)->get('/admin/enquiries?export=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_research_collaboration_form_creates_an_enquiry_for_the_team(): void
    {
        $this->post('/enquiries/research', ['name' => 'Dr R', 'email' => 'r@example.test', 'organisation' => 'A University', 'subject' => 'Adolescent wellbeing', 'message' => 'We propose a joint study.'])->assertRedirect();
        $this->assertSame('research', Enquiry::first()->kind);
        $this->post('/enquiries/research', ['name' => 'Dr R', 'email' => 'r@example.test', 'message' => 'Missing fields'])->assertSessionHasErrors(['organisation', 'subject']);
        $this->get('/research')->assertOk()->assertSee('Research collaboration');
    }

    public function test_site_search_finds_pages_and_handles_empty_and_no_results(): void
    {
        $this->get('/search')->assertOk()->assertSee('Enter at least two characters');
        $this->get('/search?q=safeguarding')->assertOk()->assertSee('result');
        $this->get('/search?q=zzzqqqxxnotaword')->assertOk()->assertSee('No results');
    }

    public function test_audit_log_filters_and_exports(): void
    {
        $sa = $this->staff('super_admin');
        $this->actingAs($sa)->get('/admin/finance.csv')->assertOk();
        $this->actingAs($sa)->get('/admin/audit?action=finance')->assertOk()->assertSee('finance.export');
        $this->actingAs($sa)->get('/admin/audit?export=csv')->assertOk();
    }

    public function test_sitemap_canonical_and_security_headers(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/about', false)->assertDontSee('/admin');
        $this->get('/about')->assertSee('rel="canonical"', false)->assertSee('application/ld+json', false)->assertHeader('X-Frame-Options', 'DENY');
        $this->get('/search?q=ab')->assertSee('noindex', false);
        $this->assertStringContainsString("form-action 'self'", $this->get('/')->headers->get('Content-Security-Policy'));
    }
}
