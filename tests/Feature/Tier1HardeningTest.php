<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Rules\StrongPassword;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class Tier1HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function reg(array $o = []): array
    {
        return $o + ['first_name' => 'Thandi', 'surname' => 'Mokoena', 'email' => 'thandi'.rand(1, 99999).'@example.org',
            'password' => 'violet-harbour-kettle-27', 'password_confirmation' => 'violet-harbour-kettle-27', 'terms' => 1, 'privacy' => 1];
    }

    public function test_csrf_verification_is_applied_to_every_public_post_route(): void
    {
        $web = $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'];
        $this->assertContains(\App\Http\Middleware\PreventRequestForgery::class, $web);
        $this->assertNotContains(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, $web);
        foreach (['login', 'register', 'enquiries/contact', 'logout', 'forgot-password', 'sponsor-a-child'] as $uri) {
            $route = Route::getRoutes()->match(\Illuminate\Http\Request::create('/'.$uri, 'POST'));
            $this->assertContains(\App\Http\Middleware\PreventRequestForgery::class, $this->app['router']->resolveMiddleware($this->app['router']->gatherRouteMiddleware($route), $route->excludedMiddleware()), $uri.' lacks CSRF');
        }
    }

    public function test_terms_and_privacy_are_required_on_the_server(): void
    {
        $this->post('/register', $this->reg(['terms' => null]))->assertSessionHasErrors('terms');
        $this->post('/register', $this->reg(['privacy' => null]))->assertSessionHasErrors('privacy');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_policy_length_strength_and_breach(): void
    {
        $check = fn (string $p) => Validator::make(['p' => $p], ['p' => [new StrongPassword(['thandi'])]])->passes();
        $this->assertFalse($check('Short1!aB'));                 // under 12
        $this->assertFalse($check('passwordpassword'));          // long but trivially guessable
        $this->assertFalse($check('thandithandithandi'));        // repeats a user input
        $this->assertTrue($check('violet-harbour-kettle-27'));

        config(['saymha.check_breached_passwords' => true]);
        $sha = strtoupper(sha1('violet-harbour-kettle-27'));
        Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($sha, 5).":42\r\n0000000000000000000000000000000000A:1")]);
        $this->assertFalse($check('violet-harbour-kettle-27'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/range/'.substr($sha, 0, 5)));
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 500)]);
        $this->assertTrue($check('violet-harbour-kettle-27'));   // fails open
    }

    public function test_registration_allows_three_accounts_per_ip_per_hour(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/register', $this->reg())->assertRedirect(route('verification.notice'));
            auth()->logout();
        }
        $this->post('/register', $this->reg())->assertSessionHasErrors('email');
    }

    public function test_login_is_limited_to_five_attempts_a_minute_per_ip_and_email(): void
    {
        $u = User::factory()->create(['password' => 'violet-harbour-kettle-27']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'violet-harbour-kettle-27'])->assertSessionHasErrors('email');
        $this->assertGuest();
        RateLimiter::clear(strtolower($u->email).'|127.0.0.1');
    }

    public function test_next_parameter_is_limited_to_allowlisted_areas(): void
    {
        $u = User::factory()->create(['password' => 'violet-harbour-kettle-27']);
        $this->get('/login?next=/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'violet-harbour-kettle-27'])->assertRedirect('/my-saymha');
    }

    public function test_admin_ip_allowlist_and_idle_timeout(): void
    {
        $this->seed(RoleSeeder::class);
        $u = User::factory()->create();
        $u->roles()->attach(Role::where('key', 'super_admin')->first());
        config(['saymha.admin_allowed_ips' => ['203.0.113.0/24']]);
        $this->actingAs($u)->get('/admin')->assertNotFound();
        config(['saymha.admin_allowed_ips' => ['127.0.0.1']]);
        $this->actingAs($u)->get('/admin')->assertOk();
        $this->actingAs($u)->withSession(['admin_seen' => time() - 3600])->get('/admin')->assertRedirect('/login?next=/admin');
        $this->assertGuest();
    }

    public function test_cross_site_admin_navigation_without_the_strict_cookie_is_not_acted_on(): void
    {
        $this->seed(RoleSeeder::class);
        config(['saymha.require_staff_2fa' => true]);
        $u = User::factory()->create(['totp_confirmed_at' => now(), 'totp_secret' => 'JBSWY3DPEHPK3PXP']);
        $u->roles()->attach(Role::where('key', 'super_admin')->first());
        $s = $this->actingAs($u)->withSession(['2fa_ok' => true, 'admin_gate' => 'x']);
        $s->withHeader('Sec-Fetch-Site', 'cross-site')->get('/admin')->assertOk()->assertSee('Continue to administration');
        $s->post('/admin/settings', [])->assertForbidden();
    }

    public function test_no_script_readable_xsrf_cookie_is_issued(): void
    {
        $this->get('/login')->assertCookieMissing('XSRF-TOKEN');
    }
}
