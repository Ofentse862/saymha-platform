@extends('layouts.portal')@section('title','Receipt')
@section('content')<div class="formcard" style="max-width:640px"><h1>Receipt</h1>
<dl class="ident" style="margin-top:16px"><div><dt>Received from</dt><dd>{{ $u->name }}</dd></div><div><dt>For</dt><dd>{{ ['membership'=>'SAYMHA annual membership','course'=>'SAYMHA certificate course'][$p->purpose] ?? 'SAYMHA contribution' }}</dd></div><div><dt>Amount</dt><dd>R{{ number_format($p->amount_cents/100,2,'.',',') }} ({{ $p->currency }})</dd></div><div><dt>Date paid</dt><dd>{{ $p->paid_at?->format('j F Y') }}</dd></div><div><dt>Reference</dt><dd>{{ $p->provider_reference }}</dd></div></dl>
<p class="small muted" style="margin-top:16px">Paid through Paystack. SAYMHA does not store card details.</p><p class="formacts"><button class="btn line" onclick="window.print()">Print</button></p></div>
@endsection
