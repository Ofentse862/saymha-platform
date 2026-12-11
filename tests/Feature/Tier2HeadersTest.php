<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tier2HeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_csp_has_nonce_report_endpoint_and_required_directives(): void
    {
        $csp = $this->get('/about')->headers->get('Content-Security-Policy');
        foreach (["frame-src 'self'", "worker-src 'self'", 'upgrade-insecure-requests', 'report-uri /csp-report', "style-src-attr 'unsafe-inline'", "object-src 'none'"] as $d) {
            $this->assertStringContainsString($d, $csp);
        }
        $this->assertMatchesRegularExpression("/style-src-elem 'self' 'nonce-[A-Za-z0-9+\\/]{20,}'/", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe", $csp);
        $this->assertStringNotContainsString('hcaptcha', $csp);
    }

    public function test_nonce_differs_per_request_and_is_shared_with_views(): void
    {
        $a = $this->get('/about')->headers->get('Content-Security-Policy');
        $b = $this->get('/about')->headers->get('Content-Security-Policy');
        preg_match("/nonce-([^']+)'/", $a, $x);
        preg_match("/nonce-([^']+)'/", $b, $y);
        $this->assertNotSame($x[1], $y[1]);
    }

    public function test_register_page_alone_allows_the_captcha_origin(): void
    {
        $r = $this->get('/register');
        $this->assertStringContainsString('hcaptcha.com', $r->headers->get('Content-Security-Policy'));
        $this->assertNull($r->headers->get('Cross-Origin-Embedder-Policy'));
    }

    public function test_cross_origin_isolation_headers_and_no_xss_auditor_header(): void
    {
        $r = $this->get('/about');
        $r->assertHeader('Cross-Origin-Resource-Policy', 'same-origin')->assertHeader('Cross-Origin-Embedder-Policy', 'require-corp');
        $this->assertNull($r->headers->get('X-XSS-Protection'));
    }

    public function test_anonymous_form_free_pages_are_publicly_cacheable_without_cookies(): void
    {
        $r = $this->get('/about');
        $cc = (string) $r->headers->get('Cache-Control');
        foreach (['public', 's-maxage=600', 'stale-while-revalidate=86400'] as $d) {
            $this->assertStringContainsString($d, $cc);
        }
        $this->assertCount(0, $r->headers->getCookies());
        $this->assertSame(1, count($r->headers->all('vary')));
    }

    public function test_pages_with_forms_or_personal_data_are_never_public(): void
    {
        foreach (['/contact', '/login', '/register', '/sponsor'] as $p) {
            $this->assertStringNotContainsString('public', (string) $this->get($p)->headers->get('Cache-Control'), $p);
        }
        $u = \App\Models\User::factory()->create();
        $this->actingAs($u)->get('/about')->assertHeader('Cache-Control', 'no-cache, private');
    }

    public function test_csp_reports_are_accepted_and_logged_without_a_session(): void
    {
        \Illuminate\Support\Facades\Log::spy();
        $this->postJson('/csp-report', ['csp-report' => ['document-uri' => 'https://saymha.org.za/', 'violated-directive' => 'img-src', 'blocked-uri' => 'https://x.test/a.png']])->assertNoContent();
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once();
    }

    public function test_security_txt_and_sitemap(): void
    {
        $txt = file_get_contents(public_path('.well-known/security.txt'));
        foreach (['Contact:', 'Expires:', 'Policy:'] as $f) {
            $this->assertStringContainsString($f, $txt);
        }
        preg_match('/Expires: (\S+)/', $txt, $m);
        $this->assertGreaterThan(time(), strtotime($m[1]));
        $this->assertLessThan(strtotime('+13 months'), strtotime($m[1]));

        config(['app.url' => 'https://saymha.org.za']);
        $r = $this->get('/sitemap.xml')->assertOk();
        $xml = simplexml_load_string($r->getContent());
        $this->assertSame('urlset', $xml->getName());
        $this->assertGreaterThan(20, count($xml->url));
        foreach ($xml->url as $u) {
            $loc = (string) $u->loc;
            $this->assertStringStartsWith('https://saymha.org.za/', $loc);
            $this->assertStringNotContainsString('www.', $loc);
            $this->get(parse_url($loc, PHP_URL_PATH))->assertOk();
        }
    }
}
