<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Support\Hub;
use Illuminate\Http\Request;

class HubController extends Controller
{
    public function opportunities(Request $r)
    {
        $q = mb_substr(trim((string) $r->query('q', '')), 0, 80);
        $cat = in_array($r->query('category'), Hub::CATEGORIES, true) ? (string) $r->query('category') : '';
        $st = in_array($r->query('status'), Hub::STATUSES, true) ? (string) $r->query('status') : '';
        $all = Hub::published('opportunity');
        $counts = [];
        foreach (Hub::STATUSES as $s) {
            $counts[$s] = $all->filter(fn ($o) => Hub::status($o) === $s)->count();
        }

        return view('hub.opportunities', ['rows' => Hub::search($q, $cat, $st), 'q' => $q, 'cat' => $cat, 'st' => $st, 'counts' => $counts, 'total' => $all->count()]);
    }

    public function opportunity(string $key)
    {
        $rec = Hub::find('opportunity', $key);

        return view('hub.opportunity', ['o' => $rec, 'related' => Hub::related($rec)]);
    }

    public function editorial()
    {
        $calls = Hub::published('opportunity')->filter(fn ($o) => in_array($o->data['category'] ?? '', ['Editorial opportunities', 'Writing and publication calls', 'Book chapter calls'], true) && ! in_array(Hub::status($o), ['Archived'], true))->values();

        return view('hub.editorial', ['calls' => $calls, 'publications' => Hub::published('publication')->sortBy('title')->values()]);
    }

    public function publication(string $key)
    {
        return view('hub.publication', ['p' => Hub::find('publication', $key)]);
    }

    public function fellowships()
    {
        $rank = ['Applications open' => 0, 'Upcoming' => 1, 'In progress' => 2, 'Completed' => 3];

        return view('hub.fellowships', ['rows' => Hub::published('cohort')->sortBy(fn ($c) => [$rank[$c->data['cohort_status'] ?? ''] ?? 4, $c->title])->values()]);
    }

    public function cohort(string $key)
    {
        return view('hub.cohort', ['c' => Hub::find('cohort', $key)]);
    }

    public function chapters()
    {
        $chapters = Hub::published('chapter')->groupBy(fn ($c) => $c->data['province'] ?? '');

        return view('hub.chapters', ['chapters' => $chapters, 'provinces' => ['Eastern Cape', 'Free State', 'Gauteng', 'KwaZulu-Natal', 'Limpopo', 'Mpumalanga', 'Northern Cape', 'North West', 'Western Cape']]);
    }

    public function collection(string $slug)
    {
        $c = Hub::collections()[$slug] ?? abort(404);

        return view('hub.collection', ['slug' => $slug, 'c' => $c, 'courses' => Course::where('is_active', true)->where('collection', $c['name'])->orderBy('level')->orderBy('slug')->get()]);
    }

    public function programme(string $key)
    {
        $p = Hub::find('programme', $key);
        $related = Hub::published('opportunity')->filter(fn ($o) => mb_strtolower($o->data['programme'] ?? '') === mb_strtolower($p->title) && Hub::status($o) !== 'Archived')->values();

        return view('hub.programme', ['p' => $p, 'related' => $related]);
    }

    /** Catalogue page for a course that has no hand-built page: description, objectives, modules and lesson summaries. */
    public function course(string $slug)
    {
        $c = Course::where('slug', $slug)->where('is_active', true)->firstOrFail();
        if (str_starts_with($c->slug, 'course-')) {
            return redirect('/'.$c->slug, 301);
        }

        return view('hub.course', ['c' => $c]);
    }
}
