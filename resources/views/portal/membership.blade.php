@extends('layouts.portal')@section('title','My Membership')
@section('content')<h1>My Membership</h1>
@php($fee=\App\Support\Membership::feeRands())
@if(! $rel)
<div class="formcard"><h2>Membership of the Association</h2>
@if($app && in_array($app->status,\App\Models\Application::OPEN))<p>Your membership application is {{ $app->status==='draft' ? 'a draft' : 'under way' }}. <a href="{{ $app->isEditableByApplicant() ? '/my-saymha/applications/'.$app->id.'/edit/1' : '/my-saymha/applications/'.$app->id }}">{{ $app->isEditableByApplicant() ? 'Continue your application' : 'View your application' }}</a></p>
@else<p>Membership is a separate, annual affiliation with the Association. It is not required to volunteer, and volunteering does not make a person a member. You can apply at any time.</p><p><a class="btn line" href="/membership">About membership</a> <a class="btn primary" href="/apply/membership">Apply for membership</a></p>@endif</div>
@elseif($rel->status==='awaiting_payment')
<div class="formcard"><h2>Complete your membership</h2><p>Your application has been approved. Membership begins once the annual fee of <b>R{{ $fee }}</b> is paid. Payment is made through Paystack, and a receipt is sent to your email address.</p>
<form method="post" action="/my-saymha/membership/renew">@csrf<div class="formacts"><button class="btn primary">Pay R{{ $fee }}</button></div></form></div>
@else
<p>Status: <b>{{ $rel->status==='active' ? 'Active' : 'Expired' }}</b>@if($rel->category) · Category: {{ $rel->category }}@endif @if($rel->member_number) · Member number: <b>{{ $rel->member_number }}</b>@endif</p>
<p>@if($rel->status==='active')Valid until <b>{{ $rel->expires_at?->format('j F Y') }}</b>.@else Your membership ended on <b>{{ $rel->expires_at?->format('j F Y') }}</b>.@endif</p>
@if(\App\Support\Membership::canRenew($rel))<div class="formcard"><h2>{{ $rel->status==='active' ? 'Renew your membership' : 'Renew membership' }}</h2><p>Renewal costs <b>R{{ $fee }}</b> and adds one year @if($rel->status==='active')to the end of the current period. @else from the date of payment.@endif</p><form method="post" action="/my-saymha/membership/renew">@csrf<div class="formacts"><button class="btn primary">Renew for R{{ $fee }}</button></div></form></div>@endif
@if($rel->status==='active' && $rel->member_number)<p><a class="btn line" href="/my-saymha/membership/card">View my member card</a> <a class="btn line" href="/my-saymha/payments">Payments and receipts</a></p>@endif
@endif
<p class="small muted">Membership is an organisational affiliation. It is not professional registration and does not carry accredited CPD.</p>
@endsection
