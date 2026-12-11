@extends('layouts.site')@section('title','Research Library')
@section('content')
<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / <a href="/learning">Learning and Research</a> / <a href="/research">Research and Scholarship</a> / Research Library</div><h1>Research Library</h1><p class="lead">A developing collection of research and policy documents on youth mental health, neurodivergence and education.</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap">
 <form class="bigsearch" method="get" action="/research-library" aria-label="Search the library"><input class="inp" name="q" value="{{ $q }}" placeholder="Search by title or author" aria-label="Search by title or author"><button class="btn primary">Search</button></form>
 <p class="small muted" style="margin:18px 0">Entries listed here are external scholarship that SAYMHA has found relevant. They are not SAYMHA publications, and each opens at its original source.</p>
 @forelse($items as $i)<article class="formcard" style="margin-bottom:12px"><h2 style="margin:0 0 6px;font-size:20px">@if($i->link())<a href="{{ $i->link() }}" rel="noopener">{{ $i->title }}</a>@else{{ $i->title }}@endif</h2><p class="small muted" style="margin:0">{{ implode(', ', $i->authors ?? []) }}</p><p class="small" style="margin:6px 0 0"><span class="chip">{{ $i->type }}</span>@if($i->doi) · DOI {{ $i->doi }}@endif</p></article>
 @empty<p>No entries match your search.</p>@endforelse
 <p style="margin-top:28px"><a class="btn primary" href="/login?next=/research/submit">Submit Research</a> <a class="btn line" href="/research">About Research and Scholarship</a></p>
</div></section></main>
@endsection
