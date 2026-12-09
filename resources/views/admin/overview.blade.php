@extends('layouts.admin')@section('title','Overview')
@section('content')<h1>Overview</h1><p class="muted">Figures are counted from organisational records. Outputs (what was done) are shown here; outcomes need verified programme data and are reported separately.</p>
<div class="pgrid2">
<div class="ptile"><h3>Accounts</h3><p style="font-size:28px;margin:0">{{ $users }}</p></div>
<div class="ptile"><h3>Enquiries awaiting a response</h3><p style="font-size:28px;margin:0">{{ $enquiries_new }}</p></div>
<div class="ptile"><h3>Payments received</h3><p style="font-size:28px;margin:0">R{{ number_format($paid_cents/100,2,'.',',') }}</p><p class="small muted">{{ $pending_payments }} pending</p></div>
<div class="ptile"><h3>Enrolments</h3>@forelse($enrolments as $s=>$n)<p style="margin:0">{{ ucwords(str_replace('_',' ',$s)) }}: {{ $n }}</p>@empty<p class="muted">None yet.</p>@endforelse</div>
</div>
<h2 style="margin-top:28px">Applications</h2>
<table class="t"><thead><tr><th>Type</th><th>Status</th><th>Count</th></tr></thead><tbody>@forelse($apps as $a)<tr><td>{{ ucfirst($a->kind) }}</td><td>{{ ucwords(str_replace('_',' ',$a->status)) }}</td><td>{{ $a->n }}</td></tr>@empty<tr><td colspan="3">No submitted applications yet.</td></tr>@endforelse</tbody></table>
@endsection
