@extends('layouts.portal')@section('title',$lesson->title)
@section('content')<div class="rp" id="rp" aria-hidden="true"></div>
<p class="small"><a href="/my-saymha/learning/{{ $course->slug }}">{{ $course->title }}</a></p>
<div class="player">@include('portal._rail')
<article class="lesson" id="lesson"><header class="lesson-head"><span class="eyebrow">Lesson {{ $n }} of {{ $total }}@if($lesson->minutes) · about {{ $lesson->minutes }} minutes @endif</span><h1>{{ $lesson->title }}</h1></header>
<div class="prose">{!! $lesson->html() !!}</div>
<div class="lessonnav">@if($prev)<a class="btn line" href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $prev->id }}">Previous lesson</a>@endif
@if($e->status==='active' && ! $done)<form method="post" action="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $lesson->id }}/complete">@csrf<button class="btn primary">Mark complete and continue</button></form>
@elseif($following)<a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $following->id }}">Next lesson</a>
@else<a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}">Back to the course</a>@endif @if($done)<span class="pill ok">Lesson complete</span>@endif</div></article></div>
@endsection
