@extends('layouts.site')@section('title','Volunteer opportunities')
@section('content')

<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/volunteer">Volunteer</a> / Opportunities</div><h1>Volunteering areas and roles</h1><p class="lead">Each area below lists the kinds of role in which volunteers contribute. Roles are published with their duties, requirements and availability when they open.</p></div></div></div>
<section class="s"><div class="wrap"><p class="mid">The areas and roles shown are suggestions that reflect how SAYMHA works. They are not current vacancies. You may apply in one or more areas, and the volunteer coordinator considers your application against the roles that are available.</p>
<div class="pgrid" style="margin-top:28px">@foreach(config('volunteering.departments') as $slug => $d)<div class="pcell" id="{{ $slug }}"><h3>{{ $d['name'] }}</h3><p>{{ $d['summary'] }}</p><ul class="ticks small">@foreach($d['roles'] as $r)<li>{{ $r }}</li>@endforeach</ul><p><a class="more" href="/login?next={{ urlencode('/volunteer/apply?department='.$slug) }}">Apply in this area</a></p></div>@endforeach</div></div></section>
<section class="s tint"><div class="wrap"><div class="cta"><div><h2>Before you apply</h2><p>Volunteering is separate from membership. Selected volunteers complete a compulsory induction course at no cost before a placement begins.</p></div><div class="acts"><a class="btn primary" href="/login?next=/volunteer/apply">Apply to volunteer</a><a class="btn line" href="/volunteer/training">Volunteer training</a></div></div></div></section></main>

@endsection
