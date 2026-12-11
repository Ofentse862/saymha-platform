@extends('layouts.admin')@section('title',$u->name)
@section('content')<p class="small"><a href="/admin/users">All users</a></p><h1>{{ $u->name }}</h1>
<p class="muted">{{ $u->email }}@if($u->mobile) · {{ $u->mobile }}@endif · Joined {{ $u->created_at?->format('j M Y') }} · <span class="pill {{ $u->status }}">{{ ucfirst($u->status) }}</span> · Email {{ $u->email_verified_at ? 'verified' : 'not verified' }}</p>
<h2 class="sec">Roles and relationships</h2><p>Roles: {{ $u->roles->pluck('label')->implode(', ') ?: 'None' }}</p>
<ul class="plain">@forelse($u->relationships as $r)<li>{{ ucfirst($r->kind) }}: {{ ucwords(str_replace('_',' ',$r->status)) }}@if($r->category) · {{ $r->category }}@endif @if($r->member_number) · {{ $r->member_number }}@endif @if($r->expires_at) · expires {{ $r->expires_at->format('j M Y') }}@endif</li>@empty<li class="muted">No membership or volunteer relationship.</li>@endforelse</ul>
<h2 class="sec">Applications</h2><ul class="plain">@forelse($apps as $a)<li><a href="/admin/applications/{{ $a->id }}">{{ $a->reference ?: 'Draft' }}</a> {{ $a->kindLabel() }} · {{ $a->statusLabel() }}</li>@empty<li class="muted">None.</li>@endforelse</ul>
<h2 class="sec">Learning</h2><ul class="plain">@forelse($enrolments as $e)<li>{{ $e->course->title }}: {{ ucwords(str_replace('_',' ',$e->status)) }} ({{ $e->progress }}%)</li>@empty<li class="muted">None.</li>@endforelse</ul>
@if($hours->isNotEmpty())<h2 class="sec">Recent volunteer hours</h2><ul class="plain">@foreach($hours as $h)<li>{{ $h->worked_on->format('j M Y') }} · {{ $h->hours }} h · {{ $h->status }} · {{ $h->activity }}</li>@endforeach</ul>@endif
@if(auth()->user()->hasPermission('finance.view'))<h2 class="sec">Payments</h2><ul class="plain">@forelse($payments as $p)<li>{{ $p->created_at->format('j M Y') }} · {{ ucfirst($p->purpose) }} · R{{ number_format($p->amount_cents/100,2) }} · {{ $p->status }}</li>@empty<li class="muted">None.</li>@endforelse</ul>@endif
@if($audit->isNotEmpty())<h2 class="sec">Audit trail</h2><ul class="plain">@foreach($audit as $a)<li>{{ $a->created_at }} · {{ $a->action }}</li>@endforeach</ul>@endif
@endsection
