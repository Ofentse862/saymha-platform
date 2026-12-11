<?php

namespace App\Support;

use App\Models\LibraryItem;
use App\Models\Record;
use App\Models\VolunteerRole;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Search across the public pages (indexed from their rendered text), the Research Library, records and open roles. */
class SiteSearch
{
    /** @return array<int, array{url:string,title:string,text:string}> */
    public static function pages(): array
    {
        return Cache::remember('site-search-index', now()->addHours(6), function () {
            $out = [];
            foreach (File::files(resource_path('views/pages')) as $f) {
                $name = Str::before($f->getFilename(), '.blade.php');
                if (in_array($name, ['course', 'programme', 'pillar', 'home'], true)) {
                    continue;
                }
                try {
                    $html = view('pages.'.$name)->render();
                } catch (\Throwable) {
                    continue;
                }
                $main = preg_match('/<main[^>]*>(.*)<\/main>/is', $html, $m) ? $m[1] : $html;
                $title = preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $main, $t) ? trim(strip_tags($t[1])) : Str::headline($name);
                $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', ' ', $main)))));
                $url = match (true) {
                    $name === 'volunteer-opportunities' => '/volunteer/opportunities', $name === 'volunteer-training' => '/volunteer/training', default => '/'.$name,
                };
                $out[] = ['url' => $url, 'title' => $title, 'text' => Str::limit($text, 6000, '')];
            }

            return $out;
        });
    }

    public static function forget(): void
    {
        Cache::forget('site-search-index');
    }

    /** @return array{pages:array, library:\Illuminate\Support\Collection, records:\Illuminate\Support\Collection, roles:\Illuminate\Support\Collection} */
    public static function run(string $q): array
    {
        $q = trim($q);
        $terms = array_values(array_filter(preg_split('/\s+/u', mb_strtolower($q)), fn ($t) => mb_strlen($t) >= 2));
        if ($terms === []) {
            return ['pages' => [], 'library' => collect(), 'records' => collect(), 'roles' => collect()];
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
        $scored = [];
        foreach (self::pages() as $p) {
            $title = mb_strtolower($p['title']);
            $body = mb_strtolower($p['text']);
            $score = 0;
            foreach ($terms as $t) {
                $hit = mb_substr_count($body, $t);
                $tHit = mb_substr_count($title, $t);
                if (! $hit && ! $tHit) {
                    continue 2;       // every word must appear on the page
                }
                $score += $tHit * 10 + min($hit, 8);
            }
            $pos = mb_stripos($p['text'], $terms[0]);
            $p['excerpt'] = $pos === false ? Str::limit($p['text'], 160) : ($pos > 60 ? '…' : '').mb_substr($p['text'], max(0, $pos - 60), 200).'…';
            $scored[] = [$score, $p];
        }
        usort($scored, fn ($a, $b) => $b[0] <=> $a[0]);

        return [
            'pages' => array_map(fn ($s) => $s[1], array_slice($scored, 0, 15)),
            'library' => LibraryItem::where('is_published', true)->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('authors', 'like', $like))->limit(8)->get(),
            'records' => Record::where('status', 'published')->where('title', 'like', $like)->limit(8)->get(),
            'roles' => VolunteerRole::listed()->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like))->limit(8)->get(),
        ];
    }
}
