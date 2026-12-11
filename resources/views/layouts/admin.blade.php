<!doctype html><html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | SAYMHA Administration</title><link rel="stylesheet" href="/css/saymha.css?v={{ substr(md5_file(public_path('css/saymha.css')), 0, 8) }}"><link rel="stylesheet" href="/css/experience.css?v={{ substr(md5_file(public_path('css/experience.css')), 0, 8) }}"></head><body class="portal">
<a class="sr" href="#main">Skip to main content</a>
@php($u = auth()->user())
@php($nav = array_filter([
 ['Overview','/admin',true],
 ['Search','/admin/search',true],
 ['Membership applications','/admin/applications?kind=membership',$u->canReview('membership')],
 ['Volunteer applications','/admin/applications?kind=volunteer',$u->canReview('volunteer')],
 ['Research submissions','/admin/applications?kind=research',$u->canReview('research')],
 ['Editorial submissions','/admin/applications?kind=editorial',$u->canReview('editorial')],
 ['Fellowship applications','/admin/applications?kind=fellowship',$u->canReview('fellowship')],
 ['Volunteers','/admin/volunteers',$u->hasPermission('volunteers.manage')],
 ['Learning','/admin/learning',$u->isLearningAdmin()],
 ['Enquiries','/admin/enquiries',$u->hasPermission('enquiries.manage')],
 ['Opportunities','/admin/records/opportunity',$u->hasPermission('content.manage')],
 ['Fellowships and cohorts','/admin/records/cohort',$u->hasPermission('content.manage')],
 ['Publications and calls','/admin/records/publication',$u->hasPermission('content.manage')],
 ['Programmes','/admin/records/programme',$u->hasPermission('content.manage')],
 ['Chapters','/admin/records/chapter',$u->hasPermission('content.manage')],
 ['Partners','/admin/records/partner',$u->hasPermission('content.manage')],
 ['Events','/admin/records/event',$u->hasPermission('content.manage')],
 ['Users and roles','/admin/users',$u->hasPermission('users.view')],
 ['Memberships','/admin/memberships',$u->hasPermission('finance.view')],
 ['Finance','/admin/finance',$u->hasPermission('finance.view')],
 ['Settings','/admin/settings',$u->hasPermission('settings.manage')],
 ['Audit log','/admin/audit',$u->hasPermission('audit.view')]], fn($n)=>$n[2]))
<header class="ptop"><div class="wrap"><a href="/" class="brand" aria-label="SAYMHA home"><img src="/img/horizontal.svg" alt="SAYMHA"></a><strong class="ptitle">Administration</strong>
<span class="who"><a href="/my-saymha">My SAYMHA</a><form method="post" action="/logout" style="display:inline">@csrf<button class="linkbtn">Sign out</button></form></span></div></header>
<div class="pshell"><nav class="pside" aria-label="Administration">@foreach($nav as $n)@php([$p,$q]=array_pad(explode('?',$n[1],2),2,null))@php($on=$p==='/admin'?request()->is('admin'):(request()->is(ltrim($p,'/').'*') && (! $q || 'kind='.request('kind')===$q)))<a href="{{ $n[1] }}" @if($on) aria-current="page" @endif>{{ $n[0] }}</a>@endforeach</nav>
<main id="main" class="pmain">@if(session('status'))<p class="okmsg" role="status">{{ session('status') }}</p>@endif @yield('content')</main></div><script src="/js/site.js?v={{ substr(md5_file(public_path('js/site.js')), 0, 8) }}" defer></script><script src="/js/motion.js?v={{ substr(md5_file(public_path('js/motion.js')), 0, 8) }}" defer></script></body></html>
