<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormalSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_legal_pages_render_without_names_numbers_or_placeholders(): void
    {
        foreach (['about', 'documents', 'privacy', 'terms', 'accessibility', 'safeguarding', 'complaints', 'contact'] as $page) {
            $r = $this->get('/'.$page)->assertOk();
            $r->assertDontSee('TO BE CONFIRMED', false)->assertDontSee('Mohloke', false);
        }
        $this->get('/leadership')->assertNotFound();
    }

    public function test_every_published_document_exists_on_disk(): void
    {
        foreach (config('documents') as $g) {
            foreach ($g['items'] as $d) {
                $this->assertFileExists(public_path(ltrim($d[2], '/')));
            }
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/register', []);
        }
        $this->post('/register', [])->assertStatus(429);
    }
}
