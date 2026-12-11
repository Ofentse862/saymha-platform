<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormalSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_identity_and_legal_pages_render_and_name_the_executive_director(): void
    {
        config(['organisation.show_placeholders' => true]);
        foreach (['about', 'leadership', 'documents', 'privacy', 'terms', 'accessibility', 'safeguarding', 'complaints', 'contact'] as $page) {
            $this->get('/'.$page)->assertOk();
        }
        $this->get('/leadership')->assertSee('Ofentse Percy Mohloke')->assertSee('REGISTRATION NUMBER TO BE CONFIRMED', false);
    }

    public function test_unconfirmed_facts_are_hidden_in_production_and_never_invented(): void
    {
        config(['organisation.show_placeholders' => false, 'organisation.registration_number' => null]);
        $this->get('/about')->assertOk()->assertDontSee('TO BE CONFIRMED', false)->assertDontSee('Registration number');
        config(['organisation.registration_number' => 'ABC-123']);
        $this->get('/about')->assertSee('ABC-123');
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
