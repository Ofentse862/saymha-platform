@extends('layouts.site')@section('title',$c->title)@section('description',\Illuminate\Support\Str::limit($c->summary, 150))
@section('content')
@php($open = $c->enrolmentOpen())
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/learning">Learning and Research</a> / <a href="{{ $c->collection ? '/oli/'.\Illuminate\Support\Str::slug($c->collection) : '/courses' }}">{{ $c->collection ? 'Open Learning' : 'Certificate Courses' }}</a> / {{ $c->code ?? $c->title }}</div><div class="x-meta" style="margin-top:18px">@if($c->code)<span class="tag">{{ $c->code }}</span>@endif<span class="tag">{{ $c->level }}</span><span class="x-status x-{{ $open ? 'open' : 'upcoming' }}"><span class="x-dot" aria-hidden="true"></span>{{ $open ? 'Enrolment open' : 'Lessons in preparation' }}</span></div><h1>{{ $c->title }}</h1><p class="lead">{{ $c->summary }}</p></div></div></div>
<section class="s" style="padding-top:44px"><div class="wrap"><div class="side-layout right wide"><div class="prose">
 @if($c->objectives)<h2>What you will learn</h2><ul class="ticks">@foreach($c->objectives as $o)<li>{{ $o }}</li>@endforeach</ul>@endif
 <h2 style="margin-top:44px">Who it is for</h2><p>{{ $c->audience }}</p>
 <h2 style="margin-top:44px">Course outline</h2>
 @foreach($c->syllabus ?? [] as $i => $m)<h3 style="margin-top:24px">Module {{ $i + 1 }}: {{ $m['title'] }}</h3><ol class="outline">@foreach($m['lessons'] as $l)<li><span class="n">{{ $loop->iteration }}</span><div><h4>{{ $l['title'] }}</h4><p class="small muted" style="margin:2px 0 0">{{ $l['summary'] }}</p></div></li>@endforeach</ol>@endforeach
 <h2 style="margin-top:44px">Assessment and certificate</h2><p>Each course ends with a short assessment. Successful learners receive a SAYMHA institutional certificate with a reference number and a verification code. It is not a SAQA-accredited qualification and carries no NQF level.</p>
 @unless($open)<div class="note"><p><strong>About this course.</strong> The outline above is the plan for the course. Its lessons are still being written, so enrolment and payment are not open yet. Nobody is charged for a course that cannot yet be studied.</p></div>@endunless
</div><aside class="enrol x-sticky"><div class="price">{{ $c->fee() }}</div><div class="small muted" style="margin-bottom:16px">{{ $c->isFree() ? 'No fee' : 'One payment' }}</div>
 @if($open)<a class="btn primary" href="/enrol/{{ $c->slug }}" style="width:100%;justify-content:center">Enrol in this course</a>@else<a class="btn line" href="/courses" style="width:100%;justify-content:center">See courses open for enrolment</a>@endif
 <ul class="small"><li><b>{{ $c->hours }} hours</b> of learning</li><li>Online, at your own pace</li><li>Level: {{ $c->level }}</li>@if($c->code)<li>Course code {{ $c->code }}</li>@endif</ul></aside></div></div></section>
</main>
@endsection
