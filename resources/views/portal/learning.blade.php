@extends('layouts.portal')@section('title','My Learning')
@section('content')<h1>My Learning</h1>
@forelse($enrolments as $e)<div class="formcard" style="margin-bottom:12px"><h2>{{ $e->course->title }}</h2><p>Status: {{ ucwords(str_replace('_',' ',$e->status)) }}@if($e->score!==null) · Score {{ $e->score }}%@endif @if($e->certificate) · <a href="/my-saymha/certificates">Certificate</a>@endif</p>
@if($e->status==='pending_payment')@php($pay=\App\Models\Payment::where('user_id',$e->user_id)->where('purpose','course')->where('purpose_id',$e->course_id)->where('status','pending')->first())@if($pay)<form method="post" action="/pay/{{ $pay->id }}">@csrf<button class="btn primary">Pay {{ $e->course->fee() }}</button></form>@endif @endif</div>
@empty<p class="muted">You are not enrolled in any course yet. <a href="/courses">Browse the Certificate Courses.</a></p>@endforelse
@endsection
