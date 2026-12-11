<!doctype html><html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | SAYMHA Administration</title><link rel="stylesheet" href="/css/saymha.css"></head><body class="portal">
<a class="sr" href="#main">Skip to main content</a>
@php($u = auth()->user())
@php($nav = array_filter([
 ['Overview','/admin',true],
 ['Membership applications','/admin/applications?kind=membership',$u->canReview('membership')],
 ['Volunteer applications','/admin/applications?kind=volunteer',$u->canReview('volunteer')],
 ['Research submissions','/admin/applications?kind=research',$u->canReview('research')],
 ['Learning','/admin/learning',$u->isLearningAdmin()],
 ['Enquiries','/admin/enquiries',$u->hasRole('super_admin')||$u->hasRole('content_editor')],
 ['Programmes','/admin/records/programme',$u->hasRole('super_admin')||$u->hasRole('content_editor')],
 ['Chapters','/admin/records/chapter',$u->hasRole('super_admin')||$u->hasRole('content_editor')],
 ['Partners','/admin/records/partner',$u->hasRole('super_admin')||$u->hasRole('content_editor')],
 ['Events','/admin/records/event',$u->hasRole('super_admin')||$u->hasRole('content_editor')],
 ['Users and roles','/admin/users',$u->hasRole('super_admin')],
 ['Finance','/admin/finance',$u->hasRole('super_admin')],
 ['Settings','/admin/settings',$u->hasRole('super_admin')],
 ['Audit log','/admin/audit',$u->hasRole('super_admin')]], fn($n)=>$n[2]))
<header class="ptop"><div class="wrap"><a href="/" class="brand" aria-label="SAYMHA home"><img src="/img/horizontal.svg" alt="SAYMHA"></a><strong class="ptitle">Administration</strong>
<span class="who"><a href="/my-saymha">My SAYMHA</a><form method="post" action="/logout" style="display:inline">@csrf<button class="linkbtn">Sign out</button></form></span></div></header>
<div class="pshell"><nav class="pside" aria-label="Administration">@foreach($nav as $n)@php([$p,$q]=array_pad(explode('?',$n[1],2),2,null))@php($on=$p==='/admin'?request()->is('admin'):(request()->is(ltrim($p,'/').'*') && (! $q || 'kind='.request('kind')===$q)))<a href="{{ $n[1] }}" @if($on) aria-current="page" @endif>{{ $n[0] }}</a>@endforeach</nav>
<main id="main" class="pmain">@if(session('status'))<p class="okmsg" role="status">{{ session('status') }}</p>@endif @yield('content')</main></div><script>var c=document.querySelector(".pside [aria-current]");if(c&&c.scrollIntoView&&matchMedia("(max-width:980px)").matches){var p=c.parentNode;p.scrollLeft=c.offsetLeft-16}</script></body></html>
