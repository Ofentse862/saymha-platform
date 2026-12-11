@extends('layouts.admin')@section('title','Search')
@section('content')<h1>Search</h1>
<form method="get" action="/admin/search" class="toolbar"><label class="sr" for="q">Search</label><input id="q" class="inp" name="q" value="{{ $q }}" placeholder="Name, email or reference" autofocus><button class="btn primary small">Search</button></form>
@if(mb_strlen($q)<2)<p class="muted">Enter at least two characters.</p>@else
@if($people->isNotEmpty())<h2 class="sec">People</h2><ul class="plain">@foreach($people as $p)<li><a href="/admin/users/{{ $p->id }}">{{ $p->name }}</a> <span class="muted small">{{ $p->email }}</span></li>@endforeach</ul>@endif
@if($applications->isNotEmpty())<h2 class="sec">Applications</h2><ul class="plain">@foreach($applications as $a)<li><a href="/admin/applications/{{ $a->id }}">{{ $a->reference ?: 'Draft #'.$a->id }}</a> {{ ucfirst($a->kind) }} · {{ $a->user->name }} <span class="muted small">{{ ucwords(str_replace('_',' ',$a->status)) }}</span></li>@endforeach</ul>@endif
@if($payments->isNotEmpty())<h2 class="sec">Payments</h2><ul class="plain">@foreach($payments as $p)<li><a href="/admin/finance?q={{ urlencode($p->provider_reference) }}">{{ $p->provider_reference }}</a> R{{ number_format($p->amount_cents/100,2) }} · {{ $p->status }}</li>@endforeach</ul>@endif
@if($enquiries->isNotEmpty())<h2 class="sec">Enquiries</h2><ul class="plain">@foreach($enquiries as $e)<li><a href="/admin/enquiries?q={{ urlencode($e->email) }}">{{ $e->name }}</a> <span class="muted small">{{ $e->subject }}</span></li>@endforeach</ul>@endif
@if($people->isEmpty() && $applications->isEmpty() && $payments->isEmpty() && $enquiries->isEmpty())<div class="empty"><h2>No results</h2><p class="muted">Nothing matches "{{ $q }}". Check the spelling or try part of an email address.</p></div>@endif
@endif
@endsection
