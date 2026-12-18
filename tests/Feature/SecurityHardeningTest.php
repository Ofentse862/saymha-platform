<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_csp_forbids_inline_scripts(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self';", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_public_pages_have_no_inline_handlers_or_scripts(): void
    {
        foreach (['/', '/about', '/courses', '/contact', '/login', '/register'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/i', $html, $path);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(src=|application\/ld\+json))/i', $html, $path);
        }
    }

    public function test_lesson_markdown_cannot_inject_script_or_unsafe_links(): void
    {
        $course = Course::create(['slug' => 'c-x', 'title' => 'X', 'hours' => 1, 'fee_cents' => 0, 'is_active' => true]);
        $l = Lesson::create(['course_id' => $course->id, 'position' => 1, 'title' => 'T', 'is_published' => true,
            'body' => "<script>alert(1)</script>\n\n[x](javascript:alert(1))\n\n<img src=x onerror=alert(1)>\n\nPlain **text**"]);
        $html = $l->html();
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringContainsString('<strong>text</strong>', $html);
    }

    public function test_structured_data_is_valid_json(): void
    {
        $html = $this->get('/')->getContent();
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $m);
        $data = json_decode($m[1] ?? '', true);
        $this->assertSame('https://schema.org', $data['@context'] ?? null);
        $types = array_column($data['@graph'] ?? [], '@type');
        $this->assertContains('NGO', $types);
        $this->assertContains('WebSite', $types);
    }

    public function test_login_is_locked_per_account_across_addresses(): void
    {
        User::factory()->create(['email' => 'target@example.test', 'password' => 'correct-horse-battery-1']);
        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.intdiv($i, 250).'.'.($i % 250 + 1)])
                ->post('/login', ['email' => 'target@example.test', 'password' => 'wrong-'.$i]);
        }
        $r = $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post('/login', ['email' => 'target@example.test', 'password' => 'correct-horse-battery-1']);
        $this->assertGuest();
        $r->assertSessionHasErrors('email');
    }

    public function test_forwarded_headers_are_not_trusted_by_default(): void
    {
        $this->withHeaders(['X-Forwarded-For' => '203.0.113.9'])->get('/');
        $this->assertNotSame('203.0.113.9', request()->ip());
    }

    public function test_sensitive_pages_are_not_cached_and_require_authentication(): void
    {
        $this->get('/my-saymha')->assertRedirect();
        $this->get('/admin')->assertRedirect();
        $this->get('/login')->assertHeader('Cache-Control');
    }

    public function test_a_learner_cannot_reach_another_learners_payment_or_hours(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $p = \App\Models\Payment::create(['user_id' => $a->id, 'purpose' => 'membership', 'amount_cents' => 100, 'status' => 'pending', 'reference' => 'T-1']);
        $this->actingAs($b)->post('/pay/'.$p->id)->assertNotFound();
        $this->actingAs($b)->get("/my-saymha/payments/{$p->id}/receipt")->assertNotFound();
    }

    public function test_staff_routes_refuse_ordinary_accounts(): void
    {
        $u = User::factory()->create();
        foreach (['/admin', '/admin/users', '/admin/audit', '/admin/finance', '/admin/users.csv'] as $path) {
            $this->actingAs($u)->get($path)->assertNotFound();
        }
    }

    public function test_missing_photographs_leave_no_broken_images(): void
    {
        foreach (['/', '/login', '/courses', '/programmes'] as $path) {
            $html = $this->get($path)->getContent();
            preg_match_all('~<img[^>]+src="(/(?:photos|img)/[^"]+)"~', $html, $m);
            foreach ($m[1] as $src) {
                $this->assertFileExists(public_path(ltrim($src, '/')), "$path references $src");
            }
        }
    }
}
