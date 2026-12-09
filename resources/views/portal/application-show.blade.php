@extends('layouts.portal')@section('title','Application')
@section('content')<h1>{{ $cfg['title'] }}</h1><p>Reference <b>{{ $a->reference }}</b> · Status <b>{{ ucwords(str_replace('_',' ',$a->status)) }}</b></p>
@if($a->decision_note)<div class="okmsg">{{ $a->decision_note }}</div>@endif
<h2>History</h2><ul>@foreach($events as $e)<li>{{ $e->created_at->format('j M Y H:i') }}: {{ ucwords(str_replace('_',' ',$e->event)) }}</li>@endforeach</ul>
@if(in_array($a->status,['submitted','under_review','info_required']))<form method="post" action="/my-saymha/applications/{{ $a->id }}/withdraw">@csrf<button class="btn line">Withdraw Application</button></form>@endif
@if($a->status==='info_required')<p><a class="btn primary" href="/my-saymha/applications/{{ $a->id }}/edit/1">Update Application</a></p>@endif
@endsection
