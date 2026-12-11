@extends('layouts.site')@section('title','Policies and documents')
@section('content')
<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / Policies and documents</div><h1>Policies and documents</h1><p class="lead">How SAYMHA is governed, how it protects young people and how it handles personal information.</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap"><div class="prose legal">
@foreach(config('documents') as $g)
<h2>{{ $g['group'] }}</h2>
<div class="docgrid">@foreach($g['items'] as $d)<a href="{{ $d[1] }}"><span>{{ $d[0] }}</span></a>@endforeach</div>
@endforeach
</div></div></section></main>
@endsection
