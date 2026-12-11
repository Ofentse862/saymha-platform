@extends('layouts.site')@section('title','Volunteer opportunities')
@section('content')

<main id="main">
<section class="band vhero"><div class="wrap"><div><div class="crumb"><a href="/">Home</a> / <a href="/volunteer">Volunteer</a> / Opportunities</div><h1>Volunteering areas and roles</h1><p class="lead">Each area lists the kinds of role in which volunteers contribute. Roles are published with their duties, requirements and availability when they open.</p></div></div></section>
<section class="s"><div class="wrap"><p class="mid" style="max-width:70ch;margin-bottom:34px">The areas and roles shown reflect how SAYMHA works. They are not current vacancies. You may apply in one or more areas, and the volunteer coordinator considers your application against the roles that are available.</p>
@php($roles=true)<div class="dir">@foreach(config('volunteering.departments') as $slug => $d)<div class="row" id="{{ $slug }}"><h3>{{ $d['name'] }}</h3><div><p>{{ $d['summary'] }}</p>@if(true)<ul class="roles">@foreach($d['roles'] as $r)<li>{{ $r }}</li>@endforeach</ul><a class="more" href="/login?next={{ urlencode('/volunteer/apply?department='.$slug) }}">Apply in this area</a>@endif</div></div>@endforeach</div>
</div></section>
<section class="closer"><div class="wrap"><div><h2>Before you apply</h2><p>Volunteering is separate from membership. Selected volunteers complete a compulsory induction course at no cost before a placement begins.</p></div><div class="acts" style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn primary big" href="/login?next=/volunteer/apply">Apply to volunteer</a><a class="btn line big" href="/volunteer/training">Volunteer training</a></div></div></section>
</main>

@endsection
