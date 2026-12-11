@extends('layouts.portal')@section('title','Payments and receipts')
@section('content')<h1>Payments and receipts</h1>
<table class="t"><thead><tr><th>Date</th><th>For</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($rows as $p)<tr><td>{{ $p->created_at->format('j M Y') }}</td><td>{{ ucfirst($p->purpose) }}</td><td>R{{ number_format($p->amount_cents/100,2,'.',',') }}</td><td>{{ ucfirst($p->status) }}</td><td>@if($p->status==='paid')<a href="/my-saymha/payments/{{ $p->id }}/receipt">Receipt</a>@endif</td></tr>@empty<tr><td colspan="5">No payments yet.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}
@endsection
