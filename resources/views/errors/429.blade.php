@extends('layouts.site')@section('title','Too many requests')
@section('content')
<main id="main"><div class="wrap" style="padding:72px 0 96px;max-width:720px"><p class="small muted">Error 429</p><h1>Too many requests</h1><p class="lead">You have made too many requests in a short time. Please wait a minute and try again.</p><p style="margin-top:28px"><a class="btn primary" href="/">Return to the home page</a> <a class="btn line" href="/contact">Contact us</a></p></div></main>
@endsection
