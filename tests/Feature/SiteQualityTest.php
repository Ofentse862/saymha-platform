<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteQualityTest extends TestCase
{
    use RefreshDatabase;

    private function pages(): array
    {
        $xml = $this->get('/sitemap.xml')->getContent();
        preg_match_all('#<loc>([^<]+)</loc>#', $xml, $m);

        return array_map(fn ($u) => parse_url($u, PHP_URL_PATH) ?: '/', $m[1]);
    }

    public function test_sitemap_lists_only_live_pages(): void
    {
        foreach ($this->pages() as $p) {
            $this->get($p)->assertOk();
        }
        $this->assertNotContains('/get-help', $this->pages());
        $this->assertNotContains('/volunteering', $this->pages());
    }

    public function test_every_linked_document_exists_in_the_public_folder(): void
    {
        foreach ($this->pages() as $p) {
            preg_match_all('#href="(/documents/[^"]+)"#', $this->get($p)->getContent(), $m);
            foreach ($m[1] as $href) {
                $this->assertFileExists(public_path($href), "$p links to missing $href");
            }
        }
    }

    public function test_pages_carry_a_social_preview_and_a_single_h1_without_skipped_levels(): void
    {
        $this->assertFileExists(public_path('img/og.png'));
        foreach ($this->pages() as $p) {
            $html = $this->get($p)->getContent();
            $this->assertStringContainsString('property="og:image"', $html, $p);
            preg_match_all('#<h([1-6])[\s>]#', $html, $m);
            $levels = array_map('intval', $m[1]);
            $this->assertSame(1, count(array_filter($levels, fn ($l) => $l === 1)), "$p h1 count");
            for ($i = 1; $i < count($levels); $i++) {
                if ($levels[$i] - $levels[$i - 1] > 1) {
                    $bad[] = "$p h{$levels[$i - 1]}>h{$levels[$i]}";
                    break;
                }
            }
        }
        $this->assertSame([], $bad ?? [], 'Heading levels are skipped');
    }

    public function test_home_hero_image_is_not_lazy_loaded(): void
    {
        $this->get('/')->assertSee('fetchpriority="high"', false);
    }
}
