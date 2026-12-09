<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $o = []): array
    {
        return array_merge(['first_name' => 'Test', 'surname' => 'Learner', 'email' => 'test@example.test',
            'password' => 'a-long-test-password', 'password_confirmation' => 'a-long-test-password', 'terms' => 1, 'privacy' => 1], $o);
    }

    public function test_registration_creates_account_with_no_role_or_relationship(): void
    {
        $this->post('/register', $this->payload())->assertRedirect('/email/verify');
        $u = User::firstWhere('email', 'test@example.test');
        $this->assertNotNull($u);
        $this->assertFalse($u->isStaff());
        $this->assertFalse($u->holds('membership'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'account.registered']);
    }

    public function test_registration_requires_acknowledgements_and_matching_password(): void
    {
        $this->post('/register', $this->payload(['terms' => null]))->assertSessionHasErrors('terms');
        $this->post('/register', $this->payload(['password_confirmation' => 'different-one-here']))->assertSessionHasErrors('password');
    }

    public function test_login_returns_to_the_original_course(): void
    {
        $u = User::factory()->create(['password' => 'a-long-test-password']);
        $this->get('/login?next=/courses/course-2/enrol')->assertOk();
        $this->post('/login', ['email' => $u->email, 'password' => 'a-long-test-password'])->assertRedirect('/courses/course-2/enrol');
    }

    public function test_external_next_is_ignored(): void
    {
        $u = User::factory()->create(['password' => 'a-long-test-password']);
        $this->get('/login?next=https://evil.test')->assertOk();
        $this->post('/login', ['email' => $u->email, 'password' => 'a-long-test-password'])->assertRedirect('/my-saymha');
    }

    public function test_login_is_rate_limited(): void
    {
        $u = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'wrong-password']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a few minutes and try again.']);
    }

    public function test_unverified_account_cannot_reach_my_saymha(): void
    {
        $u = User::factory()->unverified()->create();
        $this->actingAs($u)->get('/my-saymha')->assertRedirect('/email/verify');
    }

    public function test_verification_link_verifies_and_returns_to_intent(): void
    {
        $u = User::factory()->unverified()->create();
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
        $this->actingAs($u)->withSession(['intent' => '/membership/apply'])->get($url)->assertRedirect('/membership/apply');
        $this->assertTrue($u->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_verification_link_is_refused(): void
    {
        $u = User::factory()->unverified()->create();
        $this->actingAs($u)->get('/email/verify/'.$u->id.'/'.sha1($u->email))->assertForbidden();
        $this->assertFalse($u->fresh()->hasVerifiedEmail());
    }
}
