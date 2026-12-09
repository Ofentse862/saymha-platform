@extends('layouts.portal')@section('title',$kind==='volunteer'?'My Volunteering':'My Membership')
@section('content')<h1>{{ $kind==='volunteer'?'My Volunteering':'My Membership' }}</h1>
<p>Status: <b>{{ $rel->status==='onboarding'?'Approved, onboarding':'Active' }}</b>@if($rel->category) · Category: {{ $rel->category }}@endif · Since {{ $rel->approved_at?->format('j F Y') }}</p>
@if($kind==='volunteer' && $rel->status==='onboarding')<div class="okmsg">Before you begin, complete the compulsory Volunteer Induction and Organisational Practice course. @if($induction)<a href="/my-saymha/learning">Open My Learning</a>@endif</div>@endif
@if($kind==='membership')<p class="small muted">Membership is an organisational affiliation. It is not professional registration and does not carry accredited CPD.</p>@endif
@endsection
