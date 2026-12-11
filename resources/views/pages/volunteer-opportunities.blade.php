@extends('layouts.site')@section('title','Volunteer opportunities')
@section('content')

<main id="main">
<section class="band vhero"><div class="wrap"><div><div class="crumb"><a href="/">Home</a> / <a href="/volunteer">Volunteer</a> / Opportunities</div><h1>Volunteering areas and roles</h1><p class="lead">Each area lists the kinds of role in which volunteers contribute. Roles are published with their duties, requirements and availability when they open.</p></div></div></section>
<section class="s"><div class="wrap"><p class="mid" style="max-width:70ch;margin-bottom:34px">The areas and roles shown reflect how SAYMHA works. They are not current vacancies. You may apply in one or more areas, and the volunteer coordinator considers your application against the roles that are available.</p>
@php($listed=\App\Models\VolunteerRole::listed()->orderBy('title')->get()->groupBy('department'))
@if($listed->isNotEmpty())<h2 style="margin-bottom:16px">Roles currently open</h2><div class="dir" style="margin-bottom:42px">@foreach($listed as $dept=>$items)@foreach($items as $role)<div class="row"><h3>{{ $role->title }}</h3><div><p>{{ $role->summary }}</p><p class="small muted">{{ $role->departmentName() }}@if($role->mode) · {{ $role->mode }}@endif @if($role->commitment) · {{ $role->commitment }}@endif @if($role->province) · {{ $role->province }}@endif @if($role->closes_on) · Closes {{ $role->closes_on->format('j F Y') }}@endif</p>@if($role->requirements)<p class="small"><b>Requirements.</b> {{ $role->requirements }}</p>@endif<a class="more" href="/login?next={{ urlencode('/volunteer/apply?department='.$dept) }}">Apply in this area</a></div></div>@endforeach @endforeach</div>@endif
<h2 style="margin-bottom:16px">Volunteering areas</h2><div class="dir">@foreach(config('volunteering.departments') as $slug => $d)<div class="row" id="{{ $slug }}"><h3>{{ $d['name'] }}</h3><div><p>{{ $d['summary'] }}</p>@if(true)<ul class="roles">@foreach($d['roles'] as $r)<li>{{ $r }}</li>@endforeach</ul><a class="more" href="/login?next={{ urlencode('/volunteer/apply?department='.$slug) }}">Apply in this area</a>@endif</div></div>@endforeach</div>
</div></section>
<section class="closer"><div class="wrap"><div><h2>Before you apply</h2><p>Volunteering is separate from membership. Selected volunteers complete a compulsory induction course at no cost before a placement begins.</p></div><div class="acts" style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn primary big" href="/login?next=/volunteer/apply">Apply to volunteer</a><a class="btn line big" href="/volunteer/training">Volunteer training</a></div></div></section>
</main>

@endsection
