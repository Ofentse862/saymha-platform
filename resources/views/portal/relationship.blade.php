@extends('layouts.portal')@section('title',$kind==='volunteer'?'My Volunteering':'My Membership')
@section('content')<h1>{{ $kind==='volunteer'?'My Volunteering':'My Membership' }}</h1>
@if(session('status'))<p class="okmsg" role="status">{{ session('status') }}</p>@endif
@if($kind==='membership')
@php($fee=\App\Support\Membership::feeRands())
@if($rel->status==='awaiting_payment')
<div class="formcard"><h2>Complete your membership</h2><p>Your application has been approved. Membership begins once the annual fee of <b>R{{ $fee }}</b> is paid. Payment is made securely through Paystack, and a receipt is sent to your email address.</p>
<form method="post" action="/my-saymha/membership/renew">@csrf<div class="formacts"><button class="btn primary">Pay R{{ $fee }} securely</button></div></form></div>
@else
<p>Status: <b>{{ $rel->status==='active' ? 'Active' : 'Expired' }}</b>@if($rel->category) · Category: {{ $rel->category }}@endif @if($rel->member_number) · Member number: <b>{{ $rel->member_number }}</b>@endif</p>
<p>@if($rel->status==='active')Valid until <b>{{ $rel->expires_at?->format('j F Y') }}</b>.@else Your membership ended on <b>{{ $rel->expires_at?->format('j F Y') }}</b>.@endif</p>
@if(\App\Support\Membership::canRenew($rel))<div class="formcard"><h2>{{ $rel->status==='active' ? 'Renew your membership' : 'Renew to restore your benefits' }}</h2><p>Renewal costs <b>R{{ $fee }}</b> and adds one year @if($rel->status==='active')to the end of your current period, so nothing is lost by renewing early.@else from today.@endif</p><form method="post" action="/my-saymha/membership/renew">@csrf<div class="formacts"><button class="btn primary">Renew for R{{ $fee }}</button></div></form></div>@endif
@if($rel->status==='active' && $rel->member_number)<p><a class="btn line" href="/my-saymha/membership/card">View my member card</a> <a class="btn line" href="/my-saymha/payments">Payments and receipts</a></p>@endif
@endif
<p class="small muted">Membership is an organisational affiliation. It is not professional registration and does not carry accredited CPD.</p>
@else
<p>Status: <b>{{ $rel->status==='onboarding'?'Approved, onboarding':'Active' }}</b>@if($rel->category) · Category: {{ $rel->category }}@endif · Since {{ $rel->approved_at?->format('j F Y') }}</p>
@if($rel->status==='onboarding')<div class="okmsg">Before you begin, complete the compulsory Volunteer Induction and Organisational Practice course. @if($induction)<a href="/my-saymha/learning">Open My Learning</a>@endif</div>@endif
@endif
@endsection
