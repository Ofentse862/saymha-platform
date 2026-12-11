@extends('layouts.portal')@section('title','Enrol')
@section('content')<h1>Enrol in {{ $course->title }}</h1><p class="muted">{{ $course->hours }} hours · {{ $course->fee() }}</p><p>{{ $course->summary }}</p>
@if($enrolment)<p class="okmsg">You are already enrolled. <a href="/my-saymha/learning">Go to My Learning</a></p>
@else<form method="post" action="/enrol/{{ $course->slug }}">@csrf<button class="btn primary">{{ $course->isFree() ? 'Confirm Enrolment' : 'Reserve My Place' }}</button></form>@endif
@endsection
