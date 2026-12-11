@extends('layouts.site')@section('title','Policies and documents')
@section('content')
<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / Policies and documents</div><h1>Policies and documents</h1><p class="lead">The governing documents and policies of SAYMHA, each available as a PDF with its owner, version and review date.</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap"><div class="prose legal">
<p>Each document carries the legal details of the organisation, the office-bearers, and a document control page that records its owner, approver, version and next review date. Each is signed by the Executive Director, Ofentse Percy Mohloke.</p>
@foreach(config('documents') as $g)
<h2>{{ $g['group'] }}</h2>
<div class="docgrid">@foreach($g['items'] as $d)<a href="{{ $d[2] }}"><b>{{ $d[0] }}</b><span>{{ $d[1] }}<small>PDF</small></span></a>@endforeach</div>
@endforeach
</div></div></section></main>
@endsection
