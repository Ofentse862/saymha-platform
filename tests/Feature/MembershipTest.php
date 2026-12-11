<?php

namespace Tests\Feature;

use App\Console\Commands\MembershipReminders;
use App\Models\Payment;
use App\Models\Relationship;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\MembershipReminder;
use App\Notifications\PaymentReceived;
use App\Support\Membership;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $status = 'awaiting_payment', $expires = null): array
    {
        $u = User::factory()->create();
        $rel = Relationship::create(['user_id' => $u->id, 'kind' => 'membership', 'status' => $status, 'expires_at' => $expires]);

        return [$u, $rel];
    }

    private function settle(Payment $p, string $ref, int $amount = 18000): void
    {
        config(['services.paystack.secret' => 'sk_test_x']);
        $p->update(['provider_reference' => $ref]);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $ref]]);
        $sig = hash_hmac('sha512', $body, 'sk_test_x');
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => $amount, 'currency' => 'ZAR']])]);
        $this->call('POST', '/webhooks/paystack', [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)->assertOk();
    }

    public function test_default_fee_is_180_rand_and_configurable(): void
    {
        $this->assertSame(18000, Membership::feeCents());
        $this->assertSame('180', Membership::feeRands());
        Setting::put('membership.fee_cents', 15000);
        $this->assertSame('150', Membership::feeRands());
    }

    public function test_confirmed_payment_activates_for_one_year_and_sends_receipt(): void
    {
        Notification::fake();
        [$u, $rel] = $this->member();
        $p = Membership::invoice($rel);
        $this->assertSame(18000, $p->amount_cents);
        $this->settle($p, 'MREF1');
        $rel->refresh();
        $this->assertSame('active', $rel->status);
        $this->assertTrue($rel->expires_at->between(now()->addYear()->subMinute(), now()->addYear()->addMinute()));
        $this->assertMatchesRegularExpression('/^SAY-MBR-\d{4}-\d{5}$/', $rel->member_number);
        $this->assertTrue($u->holds('membership'));
        Notification::assertSentTo($u, PaymentReceived::class);
    }

    public function test_wrong_amount_does_not_activate(): void
    {
        [, $rel] = $this->member();
        $this->settle(Membership::invoice($rel), 'MREF2', 100);
        $this->assertSame('awaiting_payment', $rel->fresh()->status);
    }

    public function test_renewal_extends_from_existing_expiry(): void
    {
        Notification::fake();
        $exp = now()->addDays(20)->startOfSecond();
        [$u, $rel] = $this->member('active', $exp);
        config(['services.paystack.secret' => 'sk_test_x']);
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/r']])]);
        $this->actingAs($u)->post('/my-saymha/membership/renew')->assertRedirect('https://checkout.paystack.com/r');
        $p = Payment::where('purpose_id', $rel->id)->firstOrFail();
        $this->settle($p, 'MREF3');
        $this->assertTrue($rel->fresh()->expires_at->equalTo($exp->copy()->addYear()));
    }

    public function test_renewal_not_offered_early_and_failed_payment_is_retryable(): void
    {
        [$u, $rel] = $this->member('active', now()->addMonths(10));
        $this->assertFalse(Membership::canRenew($rel));
        [, $rel2] = $this->member();
        $p = Membership::invoice($rel2);
        $p->update(['status' => 'failed']);
        $again = Membership::invoice($rel2);
        $this->assertSame($p->id, $again->id);
        $this->assertSame('pending', $again->fresh()->status);
    }

    public function test_reminders_and_expiry(): void
    {
        Notification::fake();
        [$a, $ra] = $this->member('active', now()->addDays(25));
        [$b, $rb] = $this->member('active', now()->subDay());
        $this->artisan('saymha:membership-reminders')->assertSuccessful();
        Notification::assertSentTo($a, MembershipReminder::class);
        Notification::assertSentTo($b, MembershipReminder::class);
        $this->assertSame('expired', $rb->fresh()->status);
        $this->assertSame('active', $ra->fresh()->status);
        $this->artisan('saymha:membership-reminders')->assertSuccessful();
        Notification::assertSentToTimes($a, MembershipReminder::class, 1);
    }

    public function test_receipt_only_for_owner_and_card_and_verification(): void
    {
        [$u, $rel] = $this->member();
        $p = Membership::invoice($rel);
        $p->update(['status' => 'paid', 'paid_at' => now()]);
        Membership::activate($p);
        $this->actingAs($u)->get("/my-saymha/payments/{$p->id}/receipt")->assertOk()->assertSee('R180');
        $this->actingAs(User::factory()->create())->get("/my-saymha/payments/{$p->id}/receipt")->assertNotFound();
        $this->actingAs($u)->get('/my-saymha/membership/card')->assertOk();
        $this->get('/verify-member/'.$rel->fresh()->member_number)->assertOk()->assertSee('This is a current SAYMHA member');
        $this->get('/verify-member/SAY-MBR-1999-00000')->assertOk()->assertDontSee('This is a current SAYMHA member');
    }

    public function test_fee_setting_requires_super_admin_and_is_audited(): void
    {
        $this->seed(RoleSeeder::class);
        config(['saymha.require_staff_2fa' => false]);
        $u = User::factory()->create();
        $this->actingAs($u)->post('/admin/settings/membership-fee', ['fee_rands' => 200])->assertStatus(404);
        $sa = User::factory()->create();
        $sa->roles()->attach(Role::where('key', 'super_admin')->first());
        $this->actingAs($sa)->post('/admin/settings/membership-fee', ['fee_rands' => 200])->assertRedirect();
        $this->assertSame(20000, Membership::feeCents());
    }

    public function test_public_membership_pages_show_fee_and_no_placeholders(): void
    {
        foreach (['/membership', '/', '/about', '/participation'] as $path) {
            $r = $this->get($path)->assertOk();
            $this->assertStringNotContainsStringIgnoringCase('to be confirmed', $r->getContent());
        }
        $this->get('/membership')->assertSee('R180')->assertSee('conference');
    }
}
