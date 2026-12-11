<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Record;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tier4InterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_hero_leads_with_volunteering_then_explore_and_the_tabs_follow_the_pillars(): void
    {
        $html = $this->get('/')->getContent();
        preg_match('~<div class="actions">(.*?)</div>~s', $html, $m);
        $this->assertStringContainsString('class="btn primary" href="/volunteer">Volunteer with SAYMHA', $m[1]);
        $this->assertStringContainsString('class="btn line" href="/pillar">Explore our work', $m[1]);
        $this->assertGreaterThan(strpos($html, 'five strategic pillars'), strpos($html, 'data-vm'));
    }

    public function test_navigation_has_four_disclosure_menus_and_no_empty_group(): void
    {
        $html = $this->get('/about')->getContent();
        $this->assertSame(4, preg_match_all('~<button type="button" class="top" aria-expanded="false" aria-controls="mn-[a-z]+">~', $html));
        $this->assertStringNotContainsString('<div class="dd"></div>', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
    }

    public function test_one_membership_and_one_volunteer_button_on_home(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertSame(1, substr_count($html, '>Volunteer with SAYMHA<'));
        $this->assertSame(1, substr_count($html, '>About membership<'));
        $this->assertSame(1, substr_count($this->get('/membership')->getContent(), '>Apply for membership<'));
    }

    public function test_trust_band_is_hidden_until_there_is_real_content_and_never_prints_small_counts(): void
    {
        $this->get('/')->assertDontSee('class="proof"', false);
        Record::create(['type' => 'partner', 'title' => 'Example Partner Organisation', 'status' => 'published', 'slug' => 'example-partner', 'data' => []]);
        Setting::put('proof.quote', ['text' => 'A permitted quotation.', 'by' => 'A named speaker, role']);
        $r = $this->get('/')->assertSee('class="proof"', false)->assertSee('Example Partner Organisation')->assertSee('A permitted quotation.')->assertSee('A named speaker, role');
        $this->assertStringNotContainsString('certificates issued', $r->getContent());
    }

    public function test_responsive_pictures_with_hashed_names_and_a_light_hero(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertMatchesRegularExpression('~<source type="image/avif" srcset="/photos/hero\.[0-9a-f]{8}-480\.avif 480w, /photos/hero\.[0-9a-f]{8}-960\.avif 960w, /photos/hero\.[0-9a-f]{8}-1600\.avif 1600w"~', $html);
        $this->assertStringContainsString('type="image/webp"', $html);
        $m = json_decode(file_get_contents(public_path('photos/manifest.json')), true)['hero'];
        $this->assertLessThan(120 * 1024, filesize(public_path("photos/hero.{$m['hash']}-1600.avif")));
        $this->assertLessThan(120 * 1024, filesize(public_path("photos/hero.{$m['hash']}-960.webp")));
        $this->assertStringContainsString('fetchpriority="high"', $html);
    }

    public function test_forms_wire_hints_and_errors_and_declare_autocomplete(): void
    {
        $html = $this->get('/register')->getContent();
        foreach (['given-name', 'family-name', 'email', 'tel', 'new-password'] as $ac) {
            $this->assertStringContainsString('autocomplete="'.$ac.'"', $html);
        }
        $this->assertStringContainsString('id="password-hint"', $html);
        $this->assertMatchesRegularExpression('~name="password"[^>]*aria-describedby="password-hint~', $html);
        $r = $this->from('/register')->post('/register', ['first_name' => 'A', 'surname' => 'B', 'email' => 'a@example.org', 'password' => 'short', 'password_confirmation' => 'short'])->assertRedirect('/register');
        $page = $this->followingRedirects()->from('/register')->post('/register', ['first_name' => 'A', 'surname' => 'B', 'email' => 'a@example.org', 'password' => 'short', 'password_confirmation' => 'short'])->getContent();
        $this->assertStringContainsString('id="password-error"', $page);
        $this->assertStringContainsString('aria-invalid="true"', $page);
        $this->assertStringContainsString('autocomplete="username"', $this->get('/login')->getContent());
        $this->assertStringContainsString('autocomplete="current-password"', $this->get('/login')->getContent());
        $this->assertStringContainsString('autocomplete="name"', $this->get('/contact')->getContent());
    }

    public function test_css_minimum_text_size_muted_colour_and_skip_link(): void
    {
        $css = file_get_contents(public_path('css/saymha.css'));
        preg_match_all('~font(?:-size)?:\s*(?:\d{3}\s+)?(\d+(?:\.\d+)?)px~', $css, $m);
        $small = array_filter($m[1], fn ($v) => (float) $v < 13);
        $this->assertSame([], array_values($small));
        $this->assertStringContainsString('--muted:#3A4A34', $css);
        $this->assertStringNotContainsString('left:-9999px', preg_replace('~position:absolute;left:-9999px~', '', substr($css, strpos($css, '/* ---- Tier 4')) ));
        $this->assertStringContainsString('.sr:focus,.sr:focus-visible{position:fixed', $css);
    }

    public function test_footer_legal_links_are_split_over_two_lines(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertSame(2, substr_count($html, '<p class="legal"'));
        $this->assertStringContainsString('South African Youth Mental Health Association</p>', $html);
    }
}
