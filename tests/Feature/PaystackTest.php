<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaystackTest extends TestCase
{
    use RefreshDatabase;

    private function reserve(): array
    {
        $this->seed(CourseSeeder::class);
        $u = User::factory()->create();
        $this->actingAs($u)->post('/enrol-2');

        return [$u, Payment::first(), Enrolment::first()];
    }

    public function test_payment_is_inactive_without_keys(): void
    {
        config(['services.paystack.secret' => null]);
        [$u, $p] = $this->reserve();
        Http::fake();
        $this->actingAs($u)->post("/pay/{$p->id}")->assertRedirect();
        Http::assertNothingSent();
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_initialise_sends_amount_in_cents_and_redirects_to_paystack(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        [$u, $p] = $this->reserve();
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']])]);
        $this->actingAs($u)->post("/pay/{$p->id}")->assertRedirect('https://checkout.paystack.com/abc');
        Http::assertSent(fn ($req) => $req['amount'] === 45000 && $req['currency'] === 'ZAR' && $req->hasHeader('Authorization'));
    }

    public function test_another_user_cannot_pay_or_see_the_payment(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        [, $p] = $this->reserve();
        $this->actingAs(User::factory()->create())->post("/pay/{$p->id}")->assertNotFound();
    }

    public function test_webhook_rejects_bad_signature_and_does_not_settle(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        [, $p] = $this->reserve();
        $p->update(['provider_reference' => 'REF1']);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'REF1']]);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => 'nope', 'CONTENT_TYPE' => 'application/json'], $body)->assertStatus(401);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_valid_webhook_settles_only_when_paystack_confirms_amount_and_activates_enrolment(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        [, $p, $e] = $this->reserve();
        $p->update(['provider_reference' => 'REF2']);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => 'REF2']]);
        $sig = hash_hmac('sha512', $body, 'sk_test_x');

        Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()
            ->push(['status' => true, 'data' => ['status' => 'success', 'amount' => 100, 'currency' => 'ZAR']])
            ->push(['status' => true, 'data' => ['status' => 'success', 'amount' => 45000, 'currency' => 'ZAR']])]);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame('pending', $p->fresh()->status);           // wrong amount: not settled
        $this->assertSame('pending_payment', $e->fresh()->status);

        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('active', $e->fresh()->status);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();   // idempotent
        $this->assertSame(1, Payment::where('status', 'paid')->count());
    }

    public function test_abandoned_status_from_paystack_keeps_the_payment_pending_so_it_can_be_retried(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        [, $p] = $this->reserve();
        $p->update(['provider_reference' => 'REF3']);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()
            ->push(['status' => true, 'data' => ['status' => 'abandoned', 'amount' => 45000, 'currency' => 'ZAR']])
            ->push(['status' => true, 'data' => ['status' => 'failed', 'amount' => 45000, 'currency' => 'ZAR']])]);
        $ps = app(\App\Services\Paystack::class);
        $this->assertSame('pending', $ps->settle('REF3')->status);
        $this->assertSame('failed', $ps->settle('REF3')->status);
    }

    public function test_sponsor_form_uses_configured_amounts_and_never_marks_paid(): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        \App\Models\Setting::put('sponsor.amounts', [7000, 12000]);
        $this->get('/sponsor')->assertOk()->assertSee('R70')->assertSee('R120')->assertDontSee('R1,000');
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/x']])]);
        $this->post('/sponsor-a-child', ['amount' => 99999, 'payer_name' => 'A', 'payer_email' => 'a@example.test'])->assertSessionHasErrors('amount');   // not a configured amount
        $this->post('/sponsor-a-child', ['amount' => 12000, 'payer_name' => 'A', 'payer_email' => 'a@example.test'])->assertRedirect('https://checkout.paystack.com/x');
        $p = Payment::first();
        $this->assertSame(12000, $p->amount_cents);
        $this->assertSame('a@example.test', $p->payer_email);   // payer details are kept for the receipt
        $this->assertSame('pending', $p->status);
        $this->post('/sponsor-a-child', ['other_rands' => 10, 'payer_name' => 'A', 'payer_email' => 'a@example.test'])->assertSessionHasErrors('other_rands');
    }
}
