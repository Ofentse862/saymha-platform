@extends('layouts.site')
@section('title','Continue to administration')
@section('content')
<main id="main" class="wrap" style="padding:72px 0"><h1>Continue to administration</h1><p class="lead">You followed a link from another site. For your protection, administration pages only open from within this site.</p><p><a class="btn primary" href="{{ $to }}">Continue</a></p></main>
@endsection
