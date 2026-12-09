<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Factory;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    private function fakeGoogle(string $email, bool $verified = true, string $id = 'g-1'): void
    {
        $su = (new SocialUser)->map(['id' => $id, 'email' => $email, 'name' => 'Gee Person']);
        $su->user = ['email_verified' => $verified, 'given_name' => 'Gee', 'family_name' => 'Person'];
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->andReturn($su);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($driver);
        $this->app->instance(Factory::class, $factory);
    }

    public function test_new_google_user_must_accept_terms_then_is_created_with_nothing_granted(): void
    {
        $this->fakeGoogle('new@example.test');
        $this->get('/auth/google/callback')->assertRedirect('/auth/google/confirm');
        $this->assertDatabaseMissing('users', ['email' => 'new@example.test']);

        $this->post('/auth/google/confirm', ['first_name' => 'Gee', 'surname' => 'Person'])->assertSessionHasErrors('terms');
        $this->post('/auth/google/confirm', ['first_name' => 'Gee', 'surname' => 'Person', 'terms' => 1, 'privacy' => 1])->assertRedirect('/my-saymha');

        $u = User::firstWhere('email', 'new@example.test');
        $this->assertTrue($u->hasVerifiedEmail());
        $this->assertFalse($u->isStaff());
        $this->assertFalse($u->holds('membership'));
    }

    public function test_links_to_existing_verified_account(): void
    {
        $u = User::factory()->create(['email' => 'a@example.test']);
        $this->fakeGoogle('a@example.test');
        $this->get('/auth/google/callback')->assertRedirect('/my-saymha');
        $this->assertSame('g-1', $u->fresh()->google_id);
    }

    public function test_refuses_to_link_unverified_local_account(): void
    {
        $u = User::factory()->unverified()->create(['email' => 'b@example.test']);
        $this->fakeGoogle('b@example.test');
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertNull($u->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_refuses_google_email_that_is_not_verified(): void
    {
        $this->fakeGoogle('c@example.test', false);
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
    }
}
