<!doctype html><html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | My SAYMHA</title><link rel="stylesheet" href="/css/saymha.css?v={{ substr(md5_file(public_path('css/saymha.css')), 0, 8) }}"></head><body class="portal">
<a class="sr" href="#main">Skip to main content</a>
@php($u = auth()->user())
@php($nav = [
  ['Dashboard','/my-saymha'],['My Profile','/my-saymha/profile'],['My Volunteering','/my-saymha/volunteering'],
  ['My Learning','/my-saymha/learning'],['My Certificates','/my-saymha/certificates'],['My Applications','/my-saymha/applications'],
  ['Opportunities','/opportunities'],['Fellowship','/apply/fellowship'],['Essay competition','/apply/essay'],['My Research','/my-saymha/research'],['My Membership','/my-saymha/membership'],['Notifications','/my-saymha/notifications'],['Account Settings','/my-saymha/settings']])
<header class="ptop"><div class="wrap"><a href="/" class="brand" aria-label="SAYMHA home"><img src="/img/horizontal.svg" alt="SAYMHA"></a><strong class="ptitle">My SAYMHA</strong>
<span class="who"><a href="/my-saymha/notifications">Notifications @php($unreadN=$u->unreadNotifications()->count())@if($unreadN) <span class="pill pending" aria-label="{{ $unreadN }} unread">{{ $unreadN }}</span>@endif</a><a href="/my-saymha/settings">Account</a>@if($u->isStaff())<a href="/admin">Administration</a>@endif<form method="post" action="/logout" style="display:inline">@csrf<button class="linkbtn">Sign out</button></form></span></div></header>
<div class="pshell"><nav class="pside" aria-label="My SAYMHA">@foreach($nav as $n)<a href="{{ $n[1] }}" @if(request()->is(ltrim($n[1],'/').($n[1]==='/my-saymha'?'':'*')) && ($n[1]!=='/my-saymha'||request()->is('my-saymha'))) aria-current="page" @endif>{{ $n[0] }}</a>@endforeach</nav>
<main id="main" class="pmain">@if(session('status'))<p class="okmsg" role="status">{{ session('status') }}</p>@endif @yield('content')</main></div><script src="/js/site.js?v={{ substr(md5_file(public_path('js/site.js')), 0, 8) }}" defer></script></body></html>
