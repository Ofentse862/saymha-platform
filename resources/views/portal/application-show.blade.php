@extends('layouts.portal')@section('title','Application')
@section('content')<h1>{{ $cfg['title'] }}</h1>
@php($target = $a->target())
<p>Reference <b>{{ $a->reference ?? 'not yet issued' }}</b> · Status <b>{{ $a->statusLabel() }}</b>@if($target) · For <a href="{{ config('records.'.$target->type.'.public') }}/{{ $target->id }}">{{ $target->title }}</a>@endif</p>
<p class="muted">{{ $a->statusMeaning() }}</p>
@if($a->decision_note)<div class="okmsg">{{ $a->decision_note }}</div>@endif
<h2>History</h2><ol class="timeline">@foreach($events as $e)<li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->format('j M Y H:i') }}</time> {{ ucwords(str_replace('_',' ',$e->event)) }}@if($e->note && ! $e->internal)<span class="small muted"> {{ $e->note }}</span>@endif</li>@endforeach</ol>
@if(in_array($a->status,['submitted','under_review','info_required']))<form method="post" action="/my-saymha/applications/{{ $a->id }}/withdraw" data-confirm="Withdraw this application? It will no longer be considered.">@csrf<button class="btn line">Withdraw Application</button></form>@endif
@if($a->status==='info_required')<p><a class="btn primary" href="/my-saymha/applications/{{ $a->id }}/edit/1">Update Application</a></p>@endif
@endsection
