@extends('layouts.site')@section('title','Search')
@section('content')<main id="main"><section class="band"><div class="wrap"><h1>Search the site</h1>
<form method="get" action="/search" class="bigsearch" role="search"><label class="sr" for="q">Search</label><input id="q" class="inp" name="q" value="{{ $q }}" placeholder="For example: safeguarding, courses, volunteering" maxlength="100"><button class="btn primary">Search</button></form></div></section>
<section class="s"><div class="wrap" style="max-width:860px">
@if(mb_strlen($q)<2)<p class="muted">Enter at least two characters to search pages, courses, programmes, events, open volunteer roles and the Research Library.</p>
@else
@php($total=count($pages)+$library->count()+$records->count()+$roles->count())
@if($total===0)<div class="empty"><h2>No results for "{{ $q }}"</h2><p class="muted">Check the spelling, try fewer words, or browse the main sections from the menu.</p></div>@else
<p class="muted" role="status">{{ $total }} result{{ $total===1?'':'s' }} for "{{ $q }}".</p>
@foreach($pages as $p)<div class="result"><h2><a href="{{ $p['url'] }}">{{ $p['title'] }}</a></h2><p>{{ $p['excerpt'] }}</p></div>@endforeach
@if($roles->isNotEmpty())<h2 class="sec">Open volunteer roles</h2>@foreach($roles as $r)<div class="result"><h3><a href="/volunteer/opportunities">{{ $r->title }}</a></h3><p>{{ \Illuminate\Support\Str::limit($r->summary,160) }}</p></div>@endforeach @endif
@if($records->isNotEmpty())<h2 class="sec">Programmes, chapters, partners and events</h2>@foreach($records as $r)<div class="result"><h3><a href="{{ config('records.'.$r->type.'.public','/') }}">{{ $r->title }}</a></h3><p class="small muted">{{ ucfirst($r->type) }}</p></div>@endforeach @endif
@if($library->isNotEmpty())<h2 class="sec">Research Library</h2>@foreach($library as $i)<div class="result"><h3><a href="/research-library?q={{ urlencode($q) }}">{{ $i->title }}</a></h3><p class="small muted">{{ $i->authors }}</p></div>@endforeach @endif
@endif @endif
</div></section></main>@endsection
