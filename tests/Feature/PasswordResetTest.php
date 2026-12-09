<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_and_known_addresses_get_the_same_answer(): void
    {
        $u = User::factory()->create();
        $a = $this->post('/forgot-password', ['email' => $u->email]);
        $b = $this->post('/forgot-password', ['email' => 'nobody@example.test']);
        $this->assertSame(session('status'), 'If that address is registered, a reset link has been sent.');
        $a->assertSessionHas('status');
        $b->assertSessionHas('status');
    }

    public function test_reset_link_changes_password(): void
    {
        Notification::fake();
        $u = User::factory()->create();
        $this->post('/forgot-password', ['email' => $u->email]);
        Notification::assertSentTo($u, ResetPassword::class, function ($n) use ($u) {
            $this->post('/reset-password', ['token' => $n->token, 'email' => $u->email, 'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password'])->assertRedirect('/login');

            return true;
        });
        $this->post('/login', ['email' => $u->email, 'password' => 'brand-new-password'])->assertRedirect('/my-saymha');
    }

    public function test_bad_token_is_refused(): void
    {
        $u = User::factory()->create();
        $this->post('/reset-password', ['token' => 'bad', 'email' => $u->email, 'password' => 'brand-new-password', 'password_confirmation' => 'brand-new-password'])->assertSessionHasErrors('email');
    }
}
