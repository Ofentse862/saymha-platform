@extends('layouts.portal')@section('title','Dashboard')
@section('content')
@php($stageLabel=['none'=>'Not started','draft'=>'Draft application','review'=>'Application under review','declined'=>'Not accepted','withdrawn'=>'Withdrawn','onboarding'=>'Onboarding','active'=>'Active'][$vol['stage']])
<h1>Dashboard</h1><p class="muted">Welcome, {{ $u->first_name ?: $u->name }}. Your SAYMHA activities and applications are in one place.</p>
@if($vol['stage']==='onboarding')<div class="okmsg">You have been conditionally accepted as a volunteer. @if(! $vol['indDone'])Complete the compulsory Volunteer Induction and Organisational Practice course to continue. <a href="/my-saymha/volunteering">Open My Volunteering</a>@else Your induction is complete. Your remaining onboarding requirements are being confirmed. <a href="/my-saymha/volunteering">Open My Volunteering</a>@endif</div>@endif
<section aria-labelledby="needs" class="formcard" style="margin-bottom:22px"><h2 id="needs" style="margin-top:0">Needs your attention</h2>
@forelse($inProgress as $ap)<p style="margin:10px 0"><a href="/my-saymha/applications/{{ $ap->id }}"><b>{{ $ap->kindLabel() }}</b>@if($t = $ap->target()), {{ $t->title }}@endif</a> <span class="chip {{ $ap->status==='info_required' ? '' : 'ok' }}">{{ $ap->statusLabel() }}</span><br><span class="small muted">{{ $ap->statusMeaning() }}</span></p>
@empty<p class="muted">Nothing is waiting on you. Browse the <a href="/opportunities">Opportunities Hub</a> for calls you can apply to, or <a href="/editorial">submit to the Editorial Office</a>.</p>@endforelse</section>
<div class="pgrid2">
 <a class="ptile" href="/my-saymha/volunteering"><span class="chip {{ $vol['stage']==='active' ? 'ok' : '' }}">{{ $stageLabel }}</span><h3 style="margin-top:8px">My Volunteering</h3><p>@switch($vol['stage'])@case('active')Your placement, onboarding record and development.@break @case('onboarding')Follow your induction and the remaining onboarding requirements.@break @case('review')Your application is being reviewed.@break @case('draft')Continue your volunteer application.@break @default Explore volunteering areas and apply to volunteer.@endswitch</p><span class="more">Open My Volunteering</span></a>
 <a class="ptile" href="/my-saymha/learning">@if($enrolments->isNotEmpty())<span class="chip">{{ $enrolments->where('status','active')->count() }} in progress</span>@endif<h3 style="margin-top:8px">My Learning</h3><p>Continue courses and view certificates.</p><span class="more">Open My Learning</span></a>
 <a class="ptile" href="/my-saymha/applications"><h3>My Applications</h3><p>Track volunteering, membership, research, editorial and fellowship applications.</p><span class="more">View applications</span></a>
 <a class="ptile" href="/my-saymha/research"><h3>My Research</h3><p>View research submissions and collaborations.</p><span class="more">Open My Research</span></a>
</div>
<h2 style="margin-top:30px">Association membership</h2>
@if($mrel && in_array($mrel->status,['active','awaiting_payment','expired'],true))
<div class="pgrid2"><a class="ptile" href="/my-saymha/membership"><span class="chip {{ $mrel->status==='active' ? 'ok' : '' }}">{{ ['active'=>'Member','awaiting_payment'=>'Payment due','expired'=>'Expired'][$mrel->status] }}</span><h3 style="margin-top:8px">My Membership</h3><p>@if($mrel->status==='active')Valid until {{ $mrel->expires_at?->format('j F Y') }}. Your card, receipts and renewal.@elseif($mrel->status==='awaiting_payment')Your application was approved. Open My Membership to complete the annual fee.@else Renew to restore your member provisions.@endif</p><span class="more">Open My Membership</span></a></div>
@elseif($mapp)
<div class="pgrid2"><a class="ptile" href="/my-saymha/applications/{{ $mapp->id }}"><span class="chip">{{ $mapp->statusLabel() }}</span><h3 style="margin-top:8px">Membership application</h3><p>Follow the progress of your application.</p><span class="more">View application</span></a></div>
@else
<div class="mempanel"><p>Membership is a separate affiliation. You can apply to become a member without affecting your volunteering activities. <a href="/my-saymha/membership">Explore membership</a></p></div>
@endif
<p class="small muted" style="margin-top:22px">Cards and statuses reflect your own records. Volunteering and membership are held independently on the same account.</p>
@endsection
