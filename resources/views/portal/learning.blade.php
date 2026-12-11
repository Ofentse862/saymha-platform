@extends('layouts.portal')@section('title','My Learning')
@section('content')<h1>My Learning</h1>
@forelse($enrolments as $e)<div class="panel"><h2>{{ $e->course->title }}</h2><p>Status: {{ ucwords(str_replace('_',' ',$e->status)) }} · {{ $e->progress }}% complete @if($e->score!==null) · Score {{ $e->score }}%@endif @if($e->certificate) · <a href="/my-saymha/certificates/{{ $e->certificate->reference }}">Certificate</a>@endif</p>
@if(in_array($e->status,['active','completed']))<p><a class="btn {{ $e->status==='active'?'primary':'line' }} small" href="/my-saymha/learning/{{ $e->course->slug }}">{{ $e->status==='active' ? ($e->progress>0?'Continue':'Open course') : 'Review course' }}</a></p>@endif
@if($e->status==='pending_payment')@php($pay=\App\Models\Payment::where('user_id',$e->user_id)->where('purpose','course')->where('purpose_id',$e->course_id)->whereIn('status',['pending','failed'])->latest('id')->first())@if($pay)<form method="post" action="/pay/{{ $pay->id }}">@csrf<button class="btn primary">{{ $pay->status==='failed' ? 'Try the payment again' : 'Pay '.$e->course->fee() }}</button></form>@endif @endif</div>
@empty<div class="empty"><h2>No courses yet</h2><p class="muted">Courses you enrol in appear here, with your progress and results.</p><p><a class="btn line" href="/courses">Browse the Certificate Courses</a></p></div>@endforelse
@endsection
