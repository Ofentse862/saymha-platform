@extends('layouts.site')@section('title','Certificate Courses')
@section('content')
@php
$all = \App\Models\Course::where('is_active', true)->whereNull('collection')->orderBy('id')->get();
$levels = ['Foundation', 'Intermediate', 'Advanced'];
$lv = in_array(request('level'), $levels, true) ? request('level') : '';
$q = mb_strtolower(trim((string) request('q')));
$rows = $all->filter(fn ($c) => ($lv === '' || $c->level === $lv) && ($q === '' || str_contains(mb_strtolower($c->title.' '.$c->code.' '.$c->summary), $q)));
$clr = $rows->filter(fn ($c) => $c->code); $org = $rows->reject(fn ($c) => $c->code);
@endphp
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/learning">Learning and Research</a> / Certificate Courses</div><h1>Certificate Courses</h1><p class="lead">The Centre for Learning and Research offers professional online courses for educators, community practitioners, volunteers and researchers, each leading to a SAYMHA certificate.</p></div><figure class="ph" style="aspect-ratio:4/3"><img src="/photos/courses.jpg" alt="Students studying together" loading="lazy"></figure></div></div>
<section class="s" style="padding-top:36px"><div class="wrap">
 <div class="factbar"><div><b>{{ $all->count() }}</b><span>courses in the catalogue</span></div><div><b>{{ $all->min('hours') }} to {{ $all->max('hours') }} hours</b><span>of structured learning</span></div><div><b>{{ \App\Models\Course::feeRange() }}</b><span>fees, each a single payment</span></div><div><b>Flexible</b><span>online, at your own pace</span></div></div>
 <form class="x-filter" method="get" action="/courses" role="search" aria-label="Search courses" style="margin-top:28px;grid-template-columns:2fr 1.3fr auto"><div class="field"><label for="q">Search by title or code</label><input class="inp" id="q" name="q" type="search" value="{{ request('q') }}" maxlength="80"></div><div class="field"><label for="level">Level</label><select class="inp" id="level" name="level"><option value="">All levels</option>@foreach($levels as $l)<option @selected($lv === $l)>{{ $l }}</option>@endforeach</select></div><div class="x-filter-go"><button class="btn primary">Search</button>@if($lv !== '' || $q !== '')<a class="btn line" href="/courses">Clear</a>@endif</div></form>
 <p class="x-count" role="status">{{ $rows->count() }} {{ $rows->count() === 1 ? 'course' : 'courses' }} shown</p>
 @if($org->isNotEmpty())<h2 style="margin-top:12px">Foundation courses for volunteers</h2><div class="x-grid" style="margin-top:20px">@foreach($org as $c)@include('hub._course-card', ['c' => $c])@endforeach</div>@endif
 @if($clr->isNotEmpty())<h2 style="margin-top:48px">Centre for Learning and Research certificate courses</h2><div class="x-grid x-rv-group" style="margin-top:20px">@foreach($clr as $c)@include('hub._course-card', ['c' => $c])@endforeach</div>@endif
 @if($rows->isEmpty())<div class="x-empty"><h3>No course matches your search</h3><p>Try fewer words or choose All levels.</p></div>@endif
 <div class="note" id="pathway" style="margin-top:48px"><p><strong>Volunteer Learning Pathway.</strong> New volunteers begin with the Volunteer Induction course, offered at no cost, and complete Safeguarding and Child Protection before undertaking any role that involves children. Free introductory learning is in <a href="/oli">Open Learning</a>.</p></div>
 <p class="small muted" style="margin-top:20px">Certificates are issued by SAYMHA as institutional certificates; they are not SAQA-accredited qualifications and carry no NQF level. A course marked “Lessons in preparation” is listed with its outline, and enrolment opens when its first lesson is published.</p>
</div></section></main>
@endsection
