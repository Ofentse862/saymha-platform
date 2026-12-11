@extends('layouts.portal')@section('title','Quiz')
@section('content')<p class="small"><a href="/my-saymha/learning/{{ $course->slug }}">{{ $course->title }}</a></p><h1>Quiz</h1>
<p class="muted">Passing mark {{ $course->passing_mark }}%. You may try again if you do not pass; up to {{ $course->max_attempts_per_day }} attempts a day.</p>
<div class="quizbar" id="quizbar" aria-live="polite"><div class="progress" role="progressbar" aria-label="Questions answered" aria-valuemin="0" aria-valuemax="{{ count($questions) }}" aria-valuenow="0"><span style="width:0"></span></div><p class="small muted"><b id="qa">0</b> of {{ count($questions) }} answered</p></div>
<form method="post" action="/my-saymha/learning/{{ $course->slug }}/quiz" data-quiz>@csrf
@foreach($questions as $q)<fieldset class="panel {{ in_array($q->id,(array)session('wrong',[]),true)?'wrong':'' }}"><legend>{{ $loop->iteration }}. {{ $q->prompt }}</legend><p class="small muted">{{ $q->multiple()?'Choose all that apply.':'Choose one answer.' }}</p>
@foreach($q->options as $i=>$o)<label class="check"><input type="{{ $q->multiple()?'checkbox':'radio' }}" name="answers[{{ $q->id }}][]" value="{{ $i }}"> {{ $o }}</label>@endforeach
@if(in_array($q->id,(array)session('wrong',[]),true) && $q->explanation)<p class="small">{{ $q->explanation }}</p>@endif</fieldset>@endforeach
<button class="btn primary">Submit answers</button></form>
@endsection
