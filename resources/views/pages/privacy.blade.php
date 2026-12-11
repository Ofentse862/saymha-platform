@extends('layouts.site')@section('title','Privacy Notice')
@section('content')
<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / Privacy Notice</div><h1>Privacy Notice</h1><p class="lead">How SAYMHA collects, uses and protects personal information under the Protection of Personal Information Act 4 of 2013 (POPIA).</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap"><div class="prose legal">
@php use App\Support\Org; @endphp
<h2>Who is responsible</h2>
<p>{{ config('organisation.legal_name') }} is the responsible party. Its Information Officer is Ofentse Percy Mohloke, the Executive Director.@if($v = Org::value('information_officer_registration')) Registration with the Information Regulator: {{ $v }}.@endif</p>
@include('partials.identity')
<h2>What we collect and why</h2>
<p>We collect only the information needed to run an account, process an application, enrol a learner, issue a certificate, receive a contribution or answer an enquiry. We do not sell personal information, and we do not use the information of children for marketing.</p>
<h2>Children</h2>
<p>Young people under 18 do not hold accounts. Information about a child is processed only with the consent of a parent or guardian, and the child’s own views are taken into account.</p>
<h2>Payments</h2>
<p>Card payments are made on the Paystack payment page. Card details never reach SAYMHA. We keep the amount, the reference and the status of each payment.</p>
<h2>Your rights</h2>
<p>You may ask to see the personal information we hold about you, to correct it, or to ask for it to be deleted where the law allows. Write to the Information Officer using the details above. You may complain to the Information Regulator of South Africa.</p>
<p>The full notice is available as a PDF: <a href="/documents/saymha-10-privacy-notice.pdf">Privacy Notice (PDF)</a>.</p>
</div></div></section></main>
@endsection
