<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_public_page_renders_without_login(): void
    {
        $pages = array_map(fn ($f) => basename($f, '.blade.php'), array_merge(glob(resource_path('views/pages/*.blade.php')), [resource_path('views/pages/research-library.blade.php')]));
        $this->assertNotEmpty($pages);
        foreach ($pages as $p) {
            $url = $p === 'home' ? '/' : '/'.str_replace('volunteer-', 'volunteer/', $p);
            $this->get($url)->assertOk()->assertSee('SAYMHA');
        }
    }

    public function test_course_page_enrol_button_goes_through_sign_in(): void
    {
        $this->get('/course-2')->assertOk()->assertSee('/login?next=/enrol-2', false);
    }

    public function test_unknown_page_is_404(): void
    {
        $this->get('/admin-overview')->assertNotFound();
    }
}
