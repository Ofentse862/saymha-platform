<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Totp;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['saymha.require_staff_2fa' => true, 'session.secure' => false]);
        $this->seed(RoleSeeder::class);
    }

    private function staff(): User
    {
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', 'super_admin')->first());

        return $u;
    }

    public function test_totp_matches_the_rfc_6238_test_vector(): void
    {
        // RFC 6238 appendix B: secret "12345678901234567890" (base32 GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ), T=59 -> 94287082 (last 6 digits)
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
        $this->assertTrue(Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '287082', 59));
        $this->assertFalse(Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '000000', 59));
    }

    public function test_staff_without_second_step_is_sent_to_set_it_up_and_cannot_reach_admin(): void
    {
        $u = $this->staff();
        $this->actingAs($u)->get('/admin')->assertRedirect('/two-factor');
        $this->actingAs($u)->get('/two-factor')->assertOk()->assertSee('Set up your second step');
        $this->actingAs($u)->get('/admin/users')->assertRedirect('/two-factor');
    }

    public function test_correct_code_confirms_and_unlocks_admin_wrong_code_does_not(): void
    {
        $u = $this->staff();
        $this->actingAs($u)->get('/two-factor');
        $secret = $u->fresh()->totp_secret;
        $this->actingAs($u)->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->actingAs($u)->get('/admin')->assertRedirect('/two-factor');
        $ok = $this->actingAs($u)->post('/two-factor', ['code' => Totp::code($secret)])->assertRedirect('/admin');
        $gate = $ok->getCookie(\App\Http\Middleware\AdminAccess::cookieName());
        $this->assertNotNull($gate);
        $this->assertSame('strict', strtolower($ok->getCookie(\App\Http\Middleware\AdminAccess::cookieName(), false, false)->getSameSite()));
        $this->actingAs($u)->withCookie(\App\Http\Middleware\AdminAccess::cookieName(), $gate->getValue())->get('/admin')->assertOk();
        $this->assertNotNull($u->fresh()->totp_confirmed_at);
    }

    public function test_non_staff_cannot_use_the_second_step_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/two-factor')->assertNotFound();
    }

    public function test_secret_is_stored_encrypted(): void
    {
        $u = $this->staff();
        $this->actingAs($u)->get('/two-factor');
        $raw = \DB::table('users')->where('id', $u->id)->value('totp_secret');
        $this->assertNotSame($u->fresh()->totp_secret, $raw);
    }
}
