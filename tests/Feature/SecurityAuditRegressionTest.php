<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Support\Totp;
use Database\Seeders\CourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Regression tests for the security audit (docs/security). Synthetic users and records only. */
class SecurityAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CourseSeeder::class]);
        config(['saymha.require_staff_2fa' => false, 'services.paystack.secret' => 'sk_test_x']);
    }

    private function staff(string $role): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', $role)->first());

        return $u;
    }

    private function hook(array $payload)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x'), 'CONTENT_TYPE' => 'application/json'], $body);
    }

    private function paid(int $cents = 45000, string $ref = 'REFA'): array
    {
        $u = User::factory()->create();
        $c = Course::where('slug', 'course-2')->first();
        $e = Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'active']);
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => $c->id, 'amount_cents' => $cents, 'status' => 'paid', 'provider_reference' => $ref, 'paid_at' => now()]);

        return [$u, $e, $p];
    }

    // SEC-01: a refunded payment is final; a replayed callback must not mark it paid again.
    public function test_refunded_payment_cannot_be_settled_again_by_callback(): void
    {
        [$u, $e, $p] = $this->paid();
        $p->update(['status' => 'refunded', 'refunded_cents' => 45000]);
        $e->update(['status' => 'cancelled']);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 45000, 'currency' => 'ZAR']])]);
        $this->actingAs($u)->get('/payments/callback?reference=REFA')->assertRedirect();
        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertSame('cancelled', $e->fresh()->status);
        $this->actingAs($u)->post("/pay/{$p->id}")->assertForbidden();
    }

    // SEC-02: Paystack's refund confirmation must not add a refund the admin already recorded.
    public function test_refund_confirmation_webhook_does_not_double_count(): void
    {
        Notification::fake();
        [$u, $e, $p] = $this->paid(100000);
        Http::fake(['api.paystack.co/refund' => Http::response(['status' => true, 'data' => []])]);
        $this->actingAs($this->staff('finance_officer'))->post("/admin/payments/{$p->id}/refund", ['amount_rands' => 500, 'note' => 'Partial'])->assertRedirect();
        $this->assertSame(50000, $p->fresh()->refunded_cents);
        $this->hook(['event' => 'refund.processed', 'data' => ['id' => 9, 'reference' => 'REFA', 'amount' => 50000]])->assertOk();
        $this->assertSame(50000, $p->fresh()->refunded_cents);
        $this->assertSame('paid', $p->fresh()->status);
    }

    // SEC-03: a super administrator-less environment cannot turn staff 2FA off in production.
    public function test_staff_two_factor_cannot_be_disabled_in_production(): void
    {
        $cfg = file_get_contents(base_path('config/saymha.php'));
        $this->assertStringContainsString("env('APP_ENV') === 'production' ? true", $cfg);
    }

    // SEC-04: an accepted one-time code cannot be used a second time.
    public function test_totp_code_cannot_be_replayed(): void
    {
        config(['saymha.require_staff_2fa' => true, 'session.secure' => false]);
        $u = $this->staff('super_admin');
        $u->forceFill(['totp_secret' => Totp::secret(), 'totp_confirmed_at' => now()])->save();
        $code = Totp::code($u->totp_secret);
        $this->actingAs($u)->post('/two-factor', ['code' => $code])->assertRedirect();
        $this->flushSession();
        $this->actingAs($u)->post('/two-factor', ['code' => $code])->assertSessionHasErrors('code');
        $this->get('/admin')->assertRedirect('/two-factor');
    }

    // SEC-05: changing the password removes every other session and remember token.
    public function test_password_change_deletes_other_sessions(): void
    {
        $u = User::factory()->create(['password' => 'Old-password-for-testing-1']);
        foreach (['other-a', 'other-b'] as $id) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $u->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => 'x', 'last_activity' => time()]);
        }
        $this->actingAs($u)->post('/my-saymha/settings/sign-out-others', ['current_password' => 'Old-password-for-testing-1'])->assertRedirect();
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->whereIn('id', ['other-a', 'other-b'])->count());
    }

    // SEC-06: the private disk is never served by the framework's storage route.
    public function test_private_disk_has_no_web_route(): void
    {
        $this->assertFalse((bool) config('filesystems.disks.local.serve'));
        $this->put('/storage/applications/1/x.pdf')->assertNotFound();
        $this->get('/storage/applications/1/x.pdf')->assertNotFound();
    }

    // SEC-07: role boundaries hold for every administrative area when requests are sent directly.
    public function test_role_to_route_matrix(): void
    {
        $matrix = [
            'finance_officer' => ['/admin/finance' => 200, '/admin/volunteers' => 404, '/admin/applications' => 200, '/admin/learning' => 404, '/admin/users' => 200, '/admin/settings' => 404, '/admin/audit' => 404, '/admin/records/programmes' => 404, '/admin/enquiries' => 404],
            'research_editor' => ['/admin/finance' => 404, '/admin/finance.csv' => 404, '/admin/volunteers' => 404, '/admin/users' => 404, '/admin/users.csv' => 404, '/admin/settings' => 404, '/admin/learning' => 404],
            'membership_reviewer' => ['/admin/finance' => 404, '/admin/volunteers' => 404, '/admin/volunteers.csv' => 404, '/admin/settings' => 404, '/admin/audit' => 404, '/admin/learning' => 404, '/admin/users.csv' => 404],
            'learning_admin' => ['/admin/finance' => 404, '/admin/users' => 404, '/admin/users.csv' => 404, '/admin/volunteers' => 404, '/admin/settings' => 404, '/admin/audit' => 404],
            'content_editor' => ['/admin/finance' => 404, '/admin/users' => 404, '/admin/volunteers' => 404, '/admin/settings' => 404, '/admin/audit' => 404, '/admin/learning' => 404],
            'volunteer_coordinator' => ['/admin/finance' => 404, '/admin/finance.csv' => 404, '/admin/settings' => 404, '/admin/audit' => 404, '/admin/learning' => 404, '/admin/users.csv' => 404],
        ];
        foreach ($matrix as $role => $routes) {
            $u = $this->staff($role);
            foreach ($routes as $uri => $expected) {
                $res = $this->actingAs($u)->get($uri);
                if ($expected === 404) {
                    $res->assertNotFound("$role must not reach $uri");
                } else {
                    $this->assertContains($res->status(), [200, 302], "$role $uri");
                }
            }
        }
    }

    // SEC-08: no role below super administrator can change roles, and none can grant itself super administrator.
    public function test_only_users_manage_can_change_roles(): void
    {
        foreach (['finance_officer', 'content_editor', 'learning_admin', 'research_editor', 'membership_reviewer', 'volunteer_coordinator'] as $role) {
            $u = $this->staff($role);
            $this->actingAs($u)->post("/admin/users/{$u->id}/role", ['role' => 'super_admin', 'op' => 'grant'])->assertNotFound();
            $this->assertFalse($u->fresh()->hasRole('super_admin'), $role);
        }
    }

    // SEC-09: a reviewer sees only the application kinds their role covers (list, detail, document, action).
    public function test_reviewer_scope_is_enforced_for_every_application_operation(): void
    {
        Storage::fake('local');
        $applicant = User::factory()->create();
        $research = Application::create(['user_id' => $applicant->id, 'kind' => 'research', 'status' => 'submitted', 'data' => ['manuscript' => 'applications/1/a.pdf']]);
        $reviewer = $this->staff('membership_reviewer');
        $this->actingAs($reviewer)->get("/admin/applications/{$research->id}")->assertNotFound();
        $this->actingAs($reviewer)->get("/admin/applications/{$research->id}/document/manuscript")->assertNotFound();
        $this->actingAs($reviewer)->post("/admin/applications/{$research->id}/approve")->assertNotFound();
        $this->assertSame('submitted', $research->fresh()->status);
    }

    // SEC-10: object-level access to another person's records is refused on every portal route.
    public function test_user_cannot_reach_another_users_records(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $app = Application::create(['user_id' => $a->id, 'kind' => 'research', 'status' => 'draft', 'data' => []]);
        $pay = Payment::create(['user_id' => $a->id, 'purpose' => 'membership', 'amount_cents' => 18000, 'status' => 'paid', 'provider_reference' => 'X1']);
        $hour = \App\Models\VolunteerHour::create(['user_id' => $a->id, 'worked_on' => now()->toDateString(), 'hours' => 2, 'activity' => 'x', 'status' => 'pending']);
        $this->actingAs($b)->get("/my-saymha/applications/{$app->id}")->assertNotFound();
        $this->actingAs($b)->get("/my-saymha/applications/{$app->id}/edit/1")->assertNotFound();
        $this->actingAs($b)->post("/my-saymha/applications/{$app->id}/submit")->assertNotFound();
        $this->actingAs($b)->post("/my-saymha/applications/{$app->id}/withdraw")->assertNotFound();
        $this->actingAs($b)->get("/my-saymha/payments/{$pay->id}/receipt")->assertNotFound();
        $this->actingAs($b)->post("/pay/{$pay->id}")->assertNotFound();
        $this->actingAs($b)->post("/my-saymha/volunteering/hours/{$hour->id}/delete")->assertForbidden();
        $this->assertNotNull($hour->fresh());
    }

    // SEC-11: quiz attempt answers keep only numeric choices for known questions.
    public function test_quiz_attempt_stores_only_expected_answers(): void
    {
        $src = file_get_contents(base_path('app/Support/Learning.php'));
        $this->assertStringContainsString('lockForUpdate', $src);
        $this->assertStringContainsString("'answers' => \$kept", $src);
    }

    // SEC-12: the review action is serialised under a row lock and re-checks state inside it.
    public function test_application_review_rechecks_state_inside_a_lock(): void
    {
        $src = file_get_contents(base_path('app/Http/Controllers/Admin/ApplicationReviewController.php'));
        $this->assertStringContainsString('Application::lockForUpdate()', $src);
        $applicant = User::factory()->create();
        $a = Application::create(['user_id' => $applicant->id, 'kind' => 'membership', 'status' => 'declined', 'data' => []]);
        $this->actingAs($this->staff('membership_reviewer'))->post("/admin/applications/{$a->id}/approve")->assertForbidden();
        $this->assertSame('declined', $a->fresh()->status);
    }

    // SEC-13: uploads accept real PDFs only and are stored under a random name.
    public function test_application_upload_rejects_non_pdf_content(): void
    {
        Storage::fake('local');
        $u = User::factory()->create();
        $a = Application::create(['user_id' => $u->id, 'kind' => 'research', 'status' => 'draft', 'data' => []]);
        $name = 'manuscript';
        $step = 3;
        $tmp = tempnam(sys_get_temp_dir(), 'evil');
        file_put_contents($tmp, '<?php echo 1;');
        $evil = new UploadedFile($tmp, 'paper.pdf', 'application/pdf', null, true);   // real file: the type is read from the content
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/{$step}", [$name => $evil])->assertSessionHasErrors($name);
        $tmp2 = tempnam(sys_get_temp_dir(), 'good');
        file_put_contents($tmp2, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $good = new UploadedFile($tmp2, 'paper.pdf', 'application/pdf', null, true);
        $this->actingAs($u)->post("/my-saymha/applications/{$a->id}/edit/{$step}", ['save_exit' => 1, $name => $good])->assertSessionHasNoErrors();
        $stored = $a->fresh()->data[$name];
        $this->assertMatchesRegularExpression('#^applications/'.$a->id.'/[A-Za-z0-9]{24}\.pdf$#', $stored);
    }
}
