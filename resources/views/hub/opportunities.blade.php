@extends('layouts.site')@section('title','Opportunities Hub')@section('description','Volunteering, fellowships, research and editorial calls, programme and cohort applications and institutional collaboration, with status, eligibility and deadlines.')
@section('content')
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/participation">Participation</a> / Opportunities Hub</div><h1>Opportunities Hub</h1><p class="lead">Every call to take part in SAYMHA’s work, in one place. Each opportunity states who may apply, when it closes and how to apply, and each application is tracked in your account.</p></div><figure class="ph" style="aspect-ratio:4/3"><img src="/photos/participation.jpg" alt="" loading="lazy"></figure></div></div>
<section class="s" style="padding-top:36px"><div class="wrap">
 <form class="x-filter" method="get" action="/opportunities" role="search" aria-label="Search and filter opportunities">
  <div class="field"><label for="q">Search by title or keyword</label><input class="inp" id="q" name="q" type="search" value="{{ $q }}" maxlength="80" autocomplete="off"></div>
  <div class="field"><label for="category">Category</label><select class="inp" id="category" name="category"><option value="">All categories</option>@foreach(\App\Support\Hub::CATEGORIES as $c)<option @selected($cat === $c)>{{ $c }}</option>@endforeach</select></div>
  <div class="field"><label for="status">Status</label><select class="inp" id="status" name="status"><option value="">Open, upcoming and closed</option>@foreach(\App\Support\Hub::STATUSES as $s)<option @selected($st === $s)>{{ $s }}</option>@endforeach</select></div>
  <div class="x-filter-go"><button class="btn primary">Search</button>@if($q !== '' || $cat !== '' || $st !== '')<a class="btn line" href="/opportunities">Clear</a>@endif</div>
 </form>
 <p class="x-count" role="status" aria-live="polite">{{ $rows->count() }} {{ $rows->count() === 1 ? 'opportunity' : 'opportunities' }} shown @if($total) · {{ $counts['Open'] }} open, {{ $counts['Upcoming'] }} upcoming, {{ $counts['Closed'] }} closed, {{ $counts['Archived'] }} archived @endif</p>
 @if($rows->isNotEmpty())
  <div class="x-grid x-rv-group">@foreach($rows as $o)@include('hub._opp-card', ['o' => $o])@endforeach</div>
 @else
  <div class="x-empty">
   <h2>{{ $total ? 'No opportunity matches your search' : 'No call is published at the moment' }}</h2>
   <p>{{ $total ? 'Try fewer words, choose All categories, or clear the status filter. Archived calls are shown only when you select Archived.' : 'Calls are published here when they open. The standing pathways below are always available and each has its own application.' }}</p>
   <div class="acts"><a class="btn primary" href="/apply/volunteer">Volunteer with SAYMHA</a><a class="btn line" href="/membership">Membership</a><a class="btn line" href="/editorial">Editorial Office</a><a class="btn line" href="/partnerships">Partner with SAYMHA</a></div>
  </div>
 @endif
</div></section>
<section class="s tint"><div class="wrap"><div class="cta"><div><h2>Standing pathways</h2><p>These do not close. Volunteering is the main way to take part, and it does not require membership.</p></div><div class="acts"><a class="btn primary" href="/volunteer">Volunteer</a><a class="btn line" href="/fellowships">Fellowships and cohorts</a><a class="btn line" href="/chapters">Join or start a chapter</a></div></div></div></section>
</main>
@endsection
