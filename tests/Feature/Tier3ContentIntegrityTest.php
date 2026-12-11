<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tier3ContentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function sitemapPaths(): array
    {
        $xml = simplexml_load_string($this->get('/sitemap.xml')->getContent());
        $out = [];
        foreach ($xml->url as $u) {
            $out[] = parse_url((string) $u->loc, PHP_URL_PATH) ?: '/';
        }

        return $out;
    }

    public function test_no_public_page_has_an_empty_hash_link_and_every_fragment_target_exists(): void
    {
        $missing = [];
        $ids = [];
        $links = [];
        foreach ($this->sitemapPaths() as $path) {
            $html = $this->get($path)->getContent();
            $this->assertStringNotContainsString('href="#"', $html, "$path has a dead # link");
            preg_match_all('/\sid="([^"]+)"/', $html, $m);
            $ids[$path] = array_flip($m[1]);
            preg_match_all('/href="(\/[^"#?]*|)#([^"]+)"/', $html, $l, PREG_SET_ORDER);
            foreach ($l as $x) {
                $links[] = [$path, $x[1] === '' ? $path : $x[1], $x[2]];
            }
        }
        foreach ($links as [$from, $to, $frag]) {
            if (! isset($ids[$to])) {
                $ids[$to] = ($r = $this->get($to))->status() === 200 ? (preg_match_all('/\sid="([^"]+)"/', $r->getContent(), $mm) ? array_flip($mm[1]) : []) : [];
            }
            if (! isset($ids[$to][$frag]) && $frag !== 'main') {
                $missing[] = "$from -> $to#$frag";
            }
        }
        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function test_programme_categories_filter_for_real(): void
    {
        $this->get('/programmes')->assertSee('/prog-1')->assertSee('/prog-8');
        $r = $this->get('/programmes?category=recognition-and-awards');
        $r->assertSee('/prog-7')->assertDontSee('href="/prog-1"', false)->assertSee('aria-current="page"', false);
        $this->get('/programmes?category=nonsense')->assertSee('/prog-1');
    }

    public function test_missing_photographs_keep_their_box_instead_of_deleting_the_figure(): void
    {
        $html = $this->get('/programmes')->getContent();
        preg_match_all('/<figure\b/', $html, $f);
        $this->assertGreaterThan(5, count($f[0]));
        $this->assertStringNotContainsString('ph-gone', $html);
        $this->assertStringNotContainsString('f.remove()', file_get_contents(public_path('js/site.js')));
        $css = file_get_contents(public_path('css/saymha.css'));
        $this->assertStringNotContainsString('.ph:not(:has(img)){display:none}', $css);
        $this->assertStringContainsString('.ph{aspect-ratio:3/2}', $css);
    }

    public function test_sponsor_page_posts_to_the_existing_paystack_checkout(): void
    {
        $this->get('/sponsor')->assertOk()->assertSee('action="/sponsor-a-child"', false)->assertSee('Proceed to secure payment');
    }
}
