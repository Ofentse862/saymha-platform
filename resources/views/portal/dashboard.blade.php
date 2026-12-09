@extends('layouts.portal')@section('title','Dashboard')
@section('content')
<h1>Dashboard</h1><p class="muted">Your relationships with SAYMHA, {{ auth()->user()->first_name ?: auth()->user()->name }}.</p>
@php($u=auth()->user())
<div class="pgrid2">
 @if($u->holds('membership'))<a class="ptile" href="/my-saymha/membership"><span class="chip ok">Member</span><h3 style="margin-top:8px">My Membership</h3><p>Your category, benefits and directory preference.</p><span class="more">Open My Membership</span></a>
 @else<a class="ptile" href="/apply/membership"><h3>Membership</h3><p>Apply for SAYMHA membership and follow your application.</p><span class="more">Apply for membership</span></a>@endif
 @if($u->involved('volunteer'))<a class="ptile" href="/my-saymha/volunteering"><span class="chip ok">Volunteer</span><h3 style="margin-top:8px">My Volunteering</h3><p>Your pathway, required training and placement.</p><span class="more">Open My Volunteering</span></a>
 @else<a class="ptile" href="/apply/volunteer"><h3>Volunteering</h3><p>Apply to volunteer with SAYMHA.</p><span class="more">Apply to volunteer</span></a>@endif
 <a class="ptile" href="/courses"><h3>Learning</h3><p>Browse Certificate Courses and continue your learning.</p><span class="more">View courses</span></a>
 <a class="ptile" href="/my-saymha/applications"><h3>My Applications</h3><p>Drafts, submitted applications and decisions.</p><span class="more">Open My Applications</span></a>
</div>
<p class="small muted" style="margin-top:22px">Membership and volunteering are separate relationships held on the same account.</p>
@endsection
