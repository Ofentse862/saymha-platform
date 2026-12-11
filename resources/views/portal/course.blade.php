@extends('layouts.portal')@section('title',$course->title)
@section('content')<p class="small"><a href="/my-saymha/learning">My Learning</a></p><h1>{{ $course->title }}</h1>
<p class="muted">{{ $course->hours }} hours · Passing mark {{ $course->passing_mark }}%</p>
@if($e->status==='completed')<p class="okmsg">Completed. @if($e->certificate)<a href="/my-saymha/certificates/{{ $e->certificate->reference }}">View your certificate</a>@endif</p>
@elseif($e->status==='pending_payment')<div class="empty"><h2>Payment is outstanding</h2><p class="muted">This course opens when the payment is confirmed.</p><p><a class="btn primary" href="/my-saymha/learning">Go to My Learning</a></p></div>
@elseif($e->status==='cancelled')<div class="empty"><h2>This enrolment was cancelled</h2></div>@endif
@if(in_array($e->status,['active','completed']))
@if($lessons->isEmpty())<div class="empty"><h2>Course content is being prepared</h2><p class="muted">The lessons for this course have not been published yet. You remain enrolled, and you will be notified in My SAYMHA when the course opens.</p></div>
@else
<div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $e->progress }}" aria-label="Course progress"><span style="width:{{ $e->progress }}%"></span></div><p class="small muted">{{ count($done) }} of {{ $lessons->count() }} lessons complete</p>
<ol class="lessons">@foreach($lessons as $l)@php($isDone=in_array($l->id,$done,true))@php($open=$isDone||$next?->id===$l->id||$e->status==='completed')<li class="{{ $isDone?'done':($open?'now':'locked') }}">@if($open)<a href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $l->id }}">{{ $l->title }}</a>@else<span>{{ $l->title }}</span>@endif<span class="small muted">{{ $isDone?'Complete':($open?'Next':'Locked') }}@if($l->minutes) · {{ $l->minutes }} min @endif</span></li>@endforeach</ol>
@if($e->status==='active')@if($quizReady)<p><a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}/quiz">Take the quiz</a></p>@elseif($next)<p><a class="btn primary" href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $next->id }}">{{ count($done)?'Continue':'Start' }} the course</a></p>@endif @endif
@if($attempts->isNotEmpty())<h2 class="sec">Quiz attempts</h2><ul class="plain">@foreach($attempts as $a)<li>{{ $a->created_at->format('j M Y H:i') }} · {{ $a->score }}% · {{ $a->passed?'Passed':'Not passed' }}</li>@endforeach</ul>@endif
@endif @endif
@endsection
