@extends('layouts.admin')@section('title','Finance')
@section('content')<h1>Payments</h1><p><a class="btn line small" href="/admin/finance.csv">Download CSV</a></p><p class="muted">Records only. Card details are never stored. Status changes come from Paystack confirmation.</p>
<table class="t"><thead><tr><th>Date</th><th>Payer</th><th>Purpose</th><th>Amount</th><th>Status</th><th>Reference</th></tr></thead><tbody>
@forelse($rows as $p)<tr><td>{{ $p->created_at->format('j M Y') }}</td><td>{{ $p->payer_name ?: ($p->user_id ? 'Account #'.$p->user_id : '') }}</td><td>{{ ucfirst($p->purpose) }}</td><td>R{{ number_format($p->amount_cents/100,2,'.',',') }}</td><td>{{ ucfirst($p->status) }}</td><td>{{ $p->provider_reference }}</td></tr>@empty<tr><td colspan="6">No payments recorded.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}
@endsection
