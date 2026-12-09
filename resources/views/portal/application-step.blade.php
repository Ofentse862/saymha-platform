@extends('layouts.portal')@section('title',$cfg['title'])
@section('content')
<p class="small muted">Step {{ $step }} of {{ $total }}</p><div class="stepbar" role="progressbar" aria-valuenow="{{ $step }}" aria-valuemin="1" aria-valuemax="{{ $total }}"><span style="width:{{ round($step/$total*100) }}%"></span></div>
<h1>{{ $sec['title'] }}</h1>
@if($a->status==='info_required' && $a->decision_note)<p class="okmsg">Further information was requested: {{ $a->decision_note }}</p>@endif
<form method="post" action="/my-saymha/applications/{{ $a->id }}/edit/{{ $step }}" enctype="multipart/form-data" class="formcard">@csrf
@foreach($sec['fields'] as $name=>$f)@include('portal._field',['name'=>$name,'f'=>$f,'a'=>$a])@endforeach
<div class="formacts">@if($step>1)<a class="btn line" href="/my-saymha/applications/{{ $a->id }}/edit/{{ $step-1 }}">Back</a>@endif
<button class="btn line" name="save_exit" value="1">Save and Return Later</button><button class="btn primary">{{ $step==$total ? 'Review Application' : 'Continue' }}</button></div></form>
@endsection
