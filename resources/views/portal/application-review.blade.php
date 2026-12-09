@extends('layouts.portal')@section('title','Review application')
@section('content')<h1>Review your application</h1><p class="muted">Check each section before you submit. You can go back and change anything.</p>
@foreach($cfg['sections'] as $key=>$sec)<div class="formcard" style="margin-bottom:16px"><h2>{{ $sec['title'] }} <a class="small" href="/my-saymha/applications/{{ $a->id }}/edit/{{ $loop->iteration }}">Edit</a></h2><dl>
@foreach($sec['fields'] as $n=>$f)<dt>{{ $f['label'] }}</dt><dd>@php($v=$a->data[$n]??'')@if($f['type']==='checkbox'){{ $v?'Yes':'No' }}@elseif($f['type']==='file'){{ $v?'Document uploaded':'None' }}@elseif(is_array($v)){{ implode(', ',$v)?:'None' }}@else{{ $v!==''?$v:'Not provided' }}@endif</dd>@endforeach</dl></div>@endforeach
@if($missing)<div class="okmsg" role="alert">Please complete these before submitting:<ul>@foreach($missing as $m)<li>{{ $m }}</li>@endforeach</ul></div>@endif
<form method="post" action="/my-saymha/applications/{{ $a->id }}/submit">@csrf<button class="btn primary" @disabled($missing)>Submit Application</button></form>
@endsection
