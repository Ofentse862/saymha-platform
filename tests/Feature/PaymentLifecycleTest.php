<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\User;
use App\Models\WebhookEvent;
use Database\Seeders\CourseSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PaymentLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, CourseSeeder::class]);
        config(['saymha.require_staff_2fa' => false, 'services.paystack.secret' => 'sk_test_x']);
    }

    private function finance(): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', 'finance_officer')->first());

        return $u;
    }

    private function paidCourse(): array
    {
        $u = User::factory()->create();
        $c = Course::where('slug', 'course-2')->first();
        $e = Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'active']);
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => $c->id, 'amount_cents' => 45000, 'status' => 'paid', 'provider_reference' => 'REFPAID', 'paid_at' => now()]);

        return [$u, $e, $p];
    }

    private function hook(array $payload)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x'), 'CONTENT_TYPE' => 'application/json'], $body);
    }

    public function test_full_refund_through_paystack_cancels_the_enrolment_and_notifies(): void
    {
        Notification::fake();
        [$u, $e, $p] = $this->paidCourse();
        Http::fake(['api.paystack.co/refund' => Http::response(['status' => true, 'data' => []])]);
        $this->actingAs($this->finance())->post("/admin/payments/{$p->id}/refund", ['note' => 'Requested by participant'])->assertRedirect();
        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertSame(45000, $p->fresh()->refunded_cents);
        $this->assertSame('cancelled', $e->fresh()->status);
        Notification::assertSentTo($u, \App\Notifications\PaymentRefunded::class);
    }

    public function test_a_refund_paystack_refuses_changes_nothing(): void
    {
        [, $e, $p] = $this->paidCourse();
        Http::fake(['api.paystack.co/refund' => Http::response(['status' => false], 400)]);
        $this->actingAs($this->finance())->post("/admin/payments/{$p->id}/refund", ['note' => 'x'])->assertStatus(502);
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('active', $e->fresh()->status);
    }

    public function test_partial_refund_keeps_access_and_cannot_exceed_the_balance(): void
    {
        [, $e, $p] = $this->paidCourse();
        Http::fake(['api.paystack.co/refund' => Http::response(['status' => true])]);
        $f = $this->finance();
        $this->actingAs($f)->post("/admin/payments/{$p->id}/refund", ['amount_rands' => 100, 'note' => 'Partial'])->assertRedirect();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame(10000, $p->fresh()->refunded_cents);
        $this->assertSame('active', $e->fresh()->status);
        $this->actingAs($f)->post("/admin/payments/{$p->id}/refund", ['amount_rands' => 400, 'note' => 'Too much'])->assertStatus(422);
    }

    public function test_membership_refund_expires_the_membership(): void
    {
        $u = User::factory()->create();
        $rel = Relationship::create(['user_id' => $u->id, 'kind' => 'membership', 'status' => 'active', 'expires_at' => now()->addYear()]);
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'membership', 'purpose_id' => $rel->id, 'amount_cents' => 18000, 'status' => 'paid', 'provider_reference' => 'REFM']);
        Http::fake(['api.paystack.co/refund' => Http::response(['status' => true])]);
        $this->actingAs($this->finance())->post("/admin/payments/{$p->id}/refund", ['note' => 'Duplicate'])->assertRedirect();
        $this->assertSame('expired', $rel->fresh()->status);
    }

    public function test_only_finance_may_refund_and_only_paid_payments(): void
    {
        [$u, , $p] = $this->paidCourse();
        $this->actingAs($u)->post("/admin/payments/{$p->id}/refund", ['note' => 'x'])->assertNotFound();
        $pending = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'amount_cents' => 1000, 'status' => 'pending']);
        $this->actingAs($this->finance())->post("/admin/payments/{$pending->id}/refund", ['note' => 'x'])->assertStatus(422);
    }

    public function test_refund_webhook_is_recorded_once(): void
    {
        [, $e, $p] = $this->paidCourse();
        $payload = ['event' => 'refund.processed', 'data' => ['id' => 77, 'transaction_reference' => 'REFPAID', 'amount' => 45000]];
        $this->hook($payload)->assertOk();
        $this->hook($payload)->assertOk();
        $this->assertSame('refunded', $p->fresh()->status);
        $this->assertSame(45000, $p->fresh()->refunded_cents);
        $this->assertSame(1, WebhookEvent::count());
    }

    public function test_failed_charge_notifies_and_stays_retryable(): void
    {
        Notification::fake();
        $u = User::factory()->create();
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => 2, 'amount_cents' => 45000, 'status' => 'pending', 'provider_reference' => 'REFFAIL']);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'failed', 'gateway_response' => 'Declined', 'amount' => 45000, 'currency' => 'ZAR']])]);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.example/x']]), 'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'failed', 'gateway_response' => 'Declined', 'amount' => 45000, 'currency' => 'ZAR']])]);
        $this->hook(['event' => 'charge.failed', 'data' => ['reference' => 'REFFAIL']])->assertOk();
        $this->assertSame('failed', $p->fresh()->status);
        Notification::assertSentTo($u, \App\Notifications\PaymentFailed::class);
        $this->actingAs($u)->post("/pay/{$p->id}")->assertRedirect();   // retry is allowed
    }

    public function test_sweep_settles_payments_whose_callback_was_missed(): void
    {
        $c = Course::where('slug', 'course-2')->first();
        $u = User::factory()->create();
        $e = Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'pending_payment']);
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => $c->id, 'amount_cents' => 45000, 'status' => 'pending', 'provider_reference' => 'REFSWEEP']);
        Payment::whereKey($p->id)->update(['created_at' => now()->subHour()]);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 45000, 'currency' => 'ZAR']])]);
        $this->artisan('saymha:payments-sweep')->assertSuccessful();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('active', $e->fresh()->status);
    }
}
