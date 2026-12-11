<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\Record;
use App\Models\Setting;

/**
 * Content for the band under the home page hero. Everything shown is real and can be traced:
 *  - partner names come from published Partner records; a logo appears only if a file public/partners/<record id>.svg|png|webp exists
 *  - counts are shown only once they reach PROOF_MIN (default 25), so the page never boasts a small or zero figure
 *  - the quotation is entered by an administrator under Settings, with its attribution and the speaker's permission
 * With none of these present the band is not rendered at all.
 */
class Proof
{
    public static function data(): array
    {
        $min = (int) config('saymha.proof_min', 25);
        $stats = [];
        $issued = Certificate::whereNull('revoked_at')->count();
        if ($issued >= $min) {
            $stats[] = ['n' => number_format($issued), 'label' => 'certificates issued to learners and educators'];
        }
        $chapters = Record::where('type', 'chapter')->where('status', 'published')->count();
        if ($chapters >= 3) {
            $stats[] = ['n' => (string) $chapters, 'label' => 'chapters'];
        }
        $partners = Record::where('type', 'partner')->where('status', 'published')->orderBy('title')->get()->map(function ($p) {
            $logo = null;
            foreach (['svg', 'png', 'webp'] as $ext) {
                if (is_file(public_path("partners/{$p->id}.{$ext}"))) {
                    $logo = "/partners/{$p->id}.{$ext}";
                    break;
                }
            }

            return ['name' => $p->title, 'logo' => $logo];
        })->all();
        $q = Setting::get('proof.quote');
        $quote = is_array($q) && ! empty($q['text']) && ! empty($q['by']) ? ['text' => $q['text'], 'by' => $q['by']] : null;

        return ['stats' => $stats, 'partners' => $partners, 'quote' => $quote, 'any' => $stats || $partners || $quote];
    }
}
