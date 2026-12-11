<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Relationship;
use App\Models\User;
use Database\Seeders\CourseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteLogicTest extends TestCase
{
    use RefreshDatabase;

    private function member(array $o = []): User
    {
        return User::factory()->create($o + ['email_verified_at' => now(), 'status' => 'active']);
    }

    public function test_suspending_an_account_ends_its_session_on_the_next_request(): void
    {
        $u = $this->member();
        $this->actingAs($u)->get('/my-saymha')->assertOk();
        $u->forceFill(['status' => 'suspended'])->save();
        $this->get('/my-saymha')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_expired_relationship_no_longer_counts(): void
    {
        $u = $this->member();
        Relationship::create(['user_id' => $u->id, 'kind' => 'membership', 'status' => 'active', 'expires_at' => now()->subDay()]);
        $this->assertFalse($u->holds('membership'));
        Relationship::where('user_id', $u->id)->update(['expires_at' => now()->addYear()]);
        $this->assertTrue($u->fresh()->holds('membership'));
    }

    public function test_failed_payment_can_be_retried(): void
    {
        $this->seed(CourseSeeder::class);
        $u = $this->member();
        $c = Course::where('fee_cents', '>', 0)->first();
        Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'pending_payment']);
        $p = Payment::create(['user_id' => $u->id, 'purpose' => 'course', 'purpose_id' => $c->id, 'amount_cents' => $c->fee_cents, 'status' => 'failed', 'provider_reference' => 'SAY-OLD']);
        $this->actingAs($u)->post('/pay/'.$p->id)->assertRedirect();
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_certificate_check_shows_only_a_masked_name(): void
    {
        $this->seed(CourseSeeder::class);
        $u = $this->member(['first_name' => 'Thandi', 'surname' => 'Nkosi', 'name' => 'Thandi Nkosi']);
        $c = Course::first();
        $e = Enrolment::create(['user_id' => $u->id, 'course_id' => $c->id, 'status' => 'completed']);
        Certificate::create(['enrolment_id' => $e->id, 'user_id' => $u->id, 'course_id' => $c->id, 'reference' => 'SAYMHA-TEST1', 'issued_at' => now()]);
        $this->get('/verify/SAYMHA-TEST1')->assertOk()->assertSee('Thandi N.')->assertDontSee('Nkosi');
    }

    public function test_friendly_error_page_and_robots_rules(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found');
        $this->assertStringContainsString('Disallow: /admin', file_get_contents(public_path('robots.txt')));
    }
}
