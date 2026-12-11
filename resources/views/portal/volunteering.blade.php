@extends('layouts.portal')@section('title','My Volunteering')
@section('content')<h1>My Volunteering</h1>
@php($stage=$j['stage'])
@if($stage==='none')
<div class="formcard"><h2>Volunteer with SAYMHA</h2><p>You have not applied to volunteer. Volunteering does not require membership. Read about the areas and roles, then submit an application.</p><p><a class="btn line" href="/volunteer/opportunities">Explore volunteering areas</a> <a class="btn primary" href="/apply/volunteer">Apply to volunteer</a></p></div>
@elseif($stage==='declined' || $stage==='withdrawn')
<div class="formcard"><h2>{{ $stage==='declined' ? 'Your last application was not accepted' : 'Your last application was withdrawn' }}</h2><p>@if($stage==='declined')You may apply again 30 days after the decision. @endif<a href="/my-saymha/applications">View My Applications</a></p><p><a class="btn line" href="/volunteer/opportunities">Explore volunteering areas</a></p></div>
@else
@if($j['rel'])<p>Status: <b>{{ $stage==='active' ? 'Active volunteer' : 'Conditionally accepted, onboarding' }}</b>@if($j['rel']->department) · Area: {{ $j['rel']->department }}@endif @if($j['rel']->approved_at) · Accepted {{ $j['rel']->approved_at->format('j F Y') }}@endif</p>@endif
@if($stage==='draft')<p>Your application is a draft. <a href="/my-saymha/applications/{{ $j['app']->id }}/edit/1">Continue your application</a></p>@endif
@if($stage==='review')<p>Your application is being considered. You will be notified of the outcome. <a href="/my-saymha/applications/{{ $j['app']->id }}">View application</a></p>@endif
@if($stage==='onboarding')<div class="okmsg">You may not begin a placement until every onboarding requirement is complete. @if(! $j['indDone'])The compulsory induction comes first.@endif</div>
<div class="formcard"><h2>Volunteer Induction and Organisational Practice</h2><p>@if($j['indDone'])Completed. @else This course is free and compulsory. @endif @if($j['induction'])<a href="/my-saymha/learning/{{ $j['induction']->course->slug }}">{{ $j['indDone'] ? 'View the course' : 'Open the course' }}</a>@endif</p></div>@endif
@if($stage==='active')<div class="formcard"><h2>Your placement</h2><p>Your onboarding is complete. Your placement, responsibilities and organisational resources are confirmed by your volunteer coordinator. Further training is available through <a href="/my-saymha/learning">My Learning</a>.</p><p><a class="btn primary small" href="/my-saymha/volunteering/hours">Record and review my contribution hours</a></p></div>@endif
<h2>Your pathway</h2>
<ol class="step-list">@foreach($j['steps'] as $i=>$st)<li class="{{ $st[2] }}"><span class="dot" aria-hidden="true">@if($st[2]==='done')✓@else{{ $i+1 }}@endif</span><div><b>{{ $st[0] }}@if($st[2]==='done') <span class="sr">(complete)</span>@elseif($st[2]==='now') <span class="sr">(current step)</span>@endif</b><span class="sm">{{ $st[1] }}</span></div></li>@endforeach</ol>
@endif
<p class="small muted">Volunteering is separate from membership. Neither requires the other.</p>
@endsection
