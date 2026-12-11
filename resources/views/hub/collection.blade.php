@extends('layouts.site')@section('title',$c['name'].' · Open Learning')@section('description',$c['lead'])
@section('content')
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/oli">Open Learning</a> / {{ $c['name'] }}</div><span class="tag" style="margin-top:18px">Learning Collection</span><h1>{{ $c['name'] }}</h1><p class="lead">{{ $c['lead'] }}</p></div><figure class="ph" style="aspect-ratio:4/3"><img src="/photos/{{ $c['photo'] }}.jpg" alt="" loading="lazy"></figure></div></div>
<section class="s"><div class="wrap"><div class="sechead"><h2>Courses in this collection</h2><p>Each course has modules, lessons, knowledge checks and a final assessment. Progress is saved to your account, and a SAYMHA certificate is issued on completion.</p></div>
 @if($courses->isNotEmpty())<div class="x-grid x-rv-group">@foreach($courses as $co)@php($mods = $co->lessons()->where('is_published', true)->count())<a class="card x-opp" href="/{{ $co->slug }}"><div class="cb"><div class="x-meta"><span class="tag">{{ $co->level }}</span><span class="fee{{ \App\Models\Course::feeClass($co->slug) }}">{{ \App\Models\Course::feeLabel($co->slug) }}</span></div><h3>{{ $co->title }}</h3><p>{{ $co->summary }}</p><dl class="x-mini"><div><dt>Duration</dt><dd>{{ $co->hours }} hours</dd></div><div><dt>Lessons</dt><dd>{{ $mods }}</dd></div></dl><span class="more">View outline and enrol</span></div></a>@endforeach</div>
 @else<div class="x-empty"><h3>No course is published in this collection yet</h3><p>See the other collection or the certificate courses.</p><div class="acts"><a class="btn primary" href="/courses">Certificate courses</a></div></div>@endif</div></section>
</main>
@endsection
