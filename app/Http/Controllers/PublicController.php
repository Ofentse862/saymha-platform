<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\LibraryItem;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function enquire(Request $r, string $kind)
    {
        abort_unless(in_array($kind, ['contact', 'partnership', 'research'], true), 404);
        if ($r->filled('website')) {      // honeypot: real people never see this field
            return back()->with('status', 'Thank you. Your message has been received.');
        }
        $d = $r->validate([
            'name' => 'required|max:150', 'email' => 'required|email|max:190', 'organisation' => 'nullable|max:190',
            'subject' => 'nullable|max:190', 'message' => 'required|max:4000',
        ]);
        if ($kind === 'research') {
            $r->validate(['organisation' => 'required', 'subject' => 'required']);
        }
        Enquiry::create($d + ['kind' => $kind]);

        return back()->with('status', 'Thank you. Your message has been received and a member of the team will respond.');
    }

    public function search(Request $r)
    {
        $q = mb_substr(trim((string) $r->query('q')), 0, 100);

        return view('search', ['q' => $q] + \App\Support\SiteSearch::run($q));
    }

    public function library(Request $r)
    {
        $q = trim((string) $r->query('q'));
        $items = LibraryItem::where('is_published', true)
            ->when($q !== '', fn ($b) => $b->where(fn ($w) => $w->where('title', 'like', '%'.$q.'%')->orWhere('authors', 'like', '%'.$q.'%')))
            ->orderBy('title')->get();

        return view('library', ['items' => $items, 'q' => $q]);
    }
}
