@extends('layouts.portal')@section('title',$lesson->title)
@section('content')<p class="small"><a href="/my-saymha/learning/{{ $course->slug }}">{{ $course->title }}</a> · Lesson {{ $n }} of {{ $total }}</p><h1>{{ $lesson->title }}</h1>
<article class="prose">{!! $lesson->html() !!}</article>
<div class="lessonnav">@if($prev)<a class="btn line" href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $prev->id }}">Previous lesson</a>@endif
@if($e->status==='active' && ! $done)<form method="post" action="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $lesson->id }}/complete">@csrf<button class="btn primary">Mark complete and continue</button></form>
@elseif($following)<a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $following->id }}">Next lesson</a>
@else<a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}">Back to the course</a>@endif</div>
@endsection
