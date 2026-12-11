@extends('layouts.site')@section('title','Leadership and governance')
@section('content')
<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / Leadership</div><h1>Leadership and governance</h1><p class="lead">The people who lead SAYMHA and the bodies that hold the organisation to account.</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap"><div class="prose legal">
@php use App\Support\Org; @endphp
<h2>Leadership</h2>
<p>SAYMHA is led by its founder and Executive Director. Further office-bearers are published here as they are appointed under the Board Charter.</p>
<div class="leaders">
@foreach(config('organisation.people') as $i => $p)
 @if($n = Org::person($p))<div class="leader {{ $i === 0 ? 'first' : '' }}"><p class="role">{{ $p['office'] }}</p><p class="nm">{{ $n }}</p><p>{{ $p['note'] }}</p></div>@endif
@endforeach
</div>
<h2>How the organisation is governed</h2>
<p>The Association is governed under its Founding Constitution and Board Charter. The Board holds the Executive Director to account, approves policy, and is bound by the Conflict of Interest Policy and the Code of Ethics and Conduct. Four advisory structures advise the Board and the Executive Director on practice, research, youth participation and safeguarding.</p>
<p><a class="btn line" href="/documents">Read the governing documents</a></p>
<h2>Legal details</h2>
@include('partials.identity')
</div></div></section></main>
@endsection
