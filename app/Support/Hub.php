<?php

namespace App\Support;

use App\Models\Record;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Read-side helpers for the Opportunities Hub, the Editorial Office, fellowships and cohorts. Only published records are ever returned. */
class Hub
{
    public const CATEGORIES = ['Volunteer opportunities', 'Membership opportunities', 'Fellowships', 'Research opportunities', 'Editorial opportunities',
        'Writing and publication calls', 'Book chapter calls', 'Programme applications', 'Cohort applications', 'Leadership opportunities',
        'Chapter opportunities', 'Institutional collaboration', 'Learning and development'];

    public const STATUSES = ['Open', 'Upcoming', 'Closed', 'Archived'];

    public static function published(string $type): Collection
    {
        return Record::where('type', $type)->where('status', 'published')->get();
    }

    public static function find(string $type, string $key): Record
    {
        abort_unless(preg_match('/^(\d+)(-[a-z0-9-]*)?$/', $key, $m), 404);

        return Record::where('type', $type)->where('status', 'published')->findOrFail((int) $m[1]);
    }

    public static function url(Record $r): string
    {
        return rtrim((string) config('records.'.$r->type.'.public'), '/').'/'.$r->id.'-'.Str::slug(Str::limit($r->title, 60, ''));
    }

    public static function date(?string $d): ?Carbon
    {
        return $d ? Carbon::parse($d)->startOfDay() : null;
    }

    /** The status shown to visitors. A call whose deadline has passed is closed even if nobody has edited it yet. */
    public static function status(Record $r): string
    {
        $s = $r->data['opp_status'] ?? 'Open';
        $deadline = self::date($r->data['deadline'] ?? null);
        if ($s === 'Open' && $deadline && $deadline->isPast() && ! $deadline->isToday()) {
            return 'Closed';
        }
        $opens = self::date($r->data['opens'] ?? null);
        if ($s === 'Open' && $opens && $opens->isFuture()) {
            return 'Upcoming';
        }

        return $s;
    }

    public static function isOpen(Record $r): bool
    {
        return self::status($r) === 'Open';
    }

    public static function illustrative(Record $r): bool
    {
        return ($r->data['illustrative'] ?? '') === 'Yes';
    }

    /** @return array<int, array{0:string,1:string}> */
    public static function faqs(Record $r): array
    {
        $out = [];
        foreach (preg_split('/\R\s*\R/', trim((string) ($r->data['faqs'] ?? ''))) ?: [] as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block))));
            if (count($lines) >= 2) {
                $out[] = [array_shift($lines), implode(' ', $lines)];
            }
        }

        return $out;
    }

    /** Filters by free text, category and status. Archived calls appear only when asked for. */
    public static function search(string $q, string $category, string $status): Collection
    {
        $rows = self::published('opportunity')->filter(function (Record $r) use ($q, $category, $status) {
            $d = $r->data;
            if ($category !== '' && ($d['category'] ?? '') !== $category) {
                return false;
            }
            $st = self::status($r);
            if ($status !== '' ? $st !== $status : $st === 'Archived') {
                return false;
            }
            if ($q !== '') {
                $hay = Str::lower($r->title.' '.($d['summary'] ?? '').' '.($d['category'] ?? '').' '.($d['eligibility_summary'] ?? ''));
                foreach (preg_split('/\s+/', Str::lower($q)) as $w) {
                    if ($w !== '' && ! str_contains($hay, $w)) {
                        return false;
                    }
                }
            }

            return true;
        });
        $rank = ['Open' => 0, 'Upcoming' => 1, 'Closed' => 2, 'Archived' => 3];

        return $rows->sortBy(fn (Record $r) => [$rank[self::status($r)] ?? 4, $r->data['deadline'] ?? '9999-12-31', $r->title])->values();
    }

    public static function related(Record $r, int $n = 3): Collection
    {
        return self::published('opportunity')->reject(fn ($o) => $o->id === $r->id || in_array(self::status($o), ['Closed', 'Archived'], true))
            ->sortByDesc(fn ($o) => (($o->data['category'] ?? '') === ($r->data['category'] ?? '') ? 2 : 0) + (($o->data['programme'] ?? 'x') === ($r->data['programme'] ?? 'y') ? 1 : 0))->take($n)->values();
    }

    /** Where the Apply button goes. Null when the call cannot be applied to right now. */
    public static function applyUrl(Record $r): ?string
    {
        if (! self::isOpen($r)) {
            return null;
        }
        $kind = $r->data['apply_kind'] ?? '';
        if (in_array($kind, \App\Models\Application::KINDS, true)) {
            return '/apply/'.$kind.'?for='.$r->id;
        }
        if ($kind === 'enquiry') {
            return '/partnerships#enquiry';
        }
        $u = (string) ($r->data['apply_url'] ?? '');

        return $kind === 'external' && str_starts_with($u, 'https://') ? $u : null;
    }

    /** Courses grouped under the two Open Learning Collections. */
    public static function collections(): array
    {
        return [
            'mind-and-wellbeing' => ['name' => 'Mind and Wellbeing', 'photo' => 'oli-mind', 'lead' => 'Self-paced learning that builds understanding of youth mental health and the skills to respond with care.'],
            'neurodiversity-and-inclusion' => ['name' => 'Neurodiversity and Inclusion', 'photo' => 'oli-neuro', 'lead' => 'Learning that helps educators, families and communities understand neurodivergence and build inclusive classrooms and programmes.'],
        ];
    }
}
