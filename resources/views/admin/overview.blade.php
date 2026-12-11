@extends('layouts.admin')@section('title','Overview')
@section('content')<h1>Overview</h1>
<p class="muted lede">Figures are counted from organisational records. Outputs (what was done) are shown here; outcomes need verified programme data and are reported separately.</p>
<h2 class="sec">Needs attention</h2>
<div class="stats">@forelse($queue as [$label,$n,$href])<a class="stat {{ $n ? 'has' : '' }}" href="{{ $href }}"><span class="fig">{{ $n }}</span><span>{{ $label }}</span></a>@empty<p class="muted">Nothing is assigned to your role.</p>@endforelse</div>
@if(! is_null($users) || ! is_null($paid_cents))
<h2 class="sec">Totals</h2><div class="stats">
@if(! is_null($users))<div class="stat"><span class="fig">{{ $users }}</span><span>Accounts</span></div>@endif
@if(! is_null($paid_cents))<div class="stat"><span class="fig">R{{ number_format($paid_cents/100,2,'.',',') }}</span><span>Payments received</span></div>@endif
@foreach($enrolments as $s=>$n)<div class="stat"><span class="fig">{{ $n }}</span><span>Enrolments: {{ ucwords(str_replace('_',' ',$s)) }}</span></div>@endforeach
</div>@endif
<h2 class="sec">Applications by status</h2>
<table class="t"><thead><tr><th>Type</th><th>Status</th><th class="num">Count</th></tr></thead><tbody>@forelse($apps as $a)<tr><td>{{ ucfirst($a->kind) }}</td><td>{{ ucwords(str_replace('_',' ',$a->status)) }}</td><td class="num">{{ $a->n }}</td></tr>@empty<tr><td colspan="3">No submitted applications yet.</td></tr>@endforelse</tbody></table>
@endsection
