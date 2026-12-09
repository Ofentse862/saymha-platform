@extends('layouts.admin')@section('title',$a->reference)
@section('content')<h1>{{ $a->reference }}</h1><p>{{ $a->user->name }} ({{ $a->user->email }}) · {{ ucwords(str_replace('_',' ',$a->status)) }}@if($a->reviewer) · Reviewer {{ $a->reviewer->name }}@endif</p>
@foreach($cfg['sections'] as $sec)<div class="formcard" style="margin-bottom:12px"><h2>{{ $sec['title'] }}</h2><dl>@foreach($sec['fields'] as $n=>$f)@php($v=$a->data[$n]??'')<dt>{{ $f['label'] }}</dt><dd>@if($f['type']==='file')@if($v)<a href="/admin/applications/{{ $a->id }}/document/{{ $n }}">Download</a>@else None @endif @elseif($f['type']==='checkbox'){{ $v?'Yes':'No' }}@elseif(is_array($v)){{ implode(', ',$v) }}@else{{ $v }}@endif</dd>@endforeach</dl></div>@endforeach
<h2>History</h2><ul>@foreach($events as $e)<li>{{ $e->created_at->format('j M Y H:i') }}: {{ ucwords(str_replace('_',' ',$e->event)) }}@if($e->internal) (internal)@endif @if($e->actor) by {{ $e->actor->name }}@endif @if($e->note): {{ $e->note }}@endif</li>@endforeach</ul>
@if(in_array($a->status,['submitted','under_review','info_required']))
<div class="formcard"><h2>Decision</h2><p class="small muted">All decisions are made by a person. Notes to the applicant are sent with the notification.</p>
@foreach(['review'=>'Start Review','request_info'=>'Request Information','approve'=>'Approve','decline'=>'Decline','note'=>'Add Internal Note'] as $k=>$l)
<form method="post" action="/admin/applications/{{ $a->id }}/{{ $k }}" style="margin:10px 0">@csrf @if($k!=='review')<textarea class="inp" name="note" rows="2" placeholder="{{ $l }} note"></textarea>@endif<button class="btn {{ $k==='approve'?'primary':'line' }}">{{ $l }}</button></form>@endforeach</div>
@endif
@endsection
