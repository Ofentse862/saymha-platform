@extends('layouts.admin')
@section('title','Review entry')
@section('content')
@php($kind=$entry->kind)
@php($scores=json_decode($review?->scores ?? '{}',true))
<a href="/admin/calls/{{ $kind }}">All submissions</a>
<h1>{{ $entry->reference }}</h1>
@if($kind==='essay')
<h2>{{ $entry->answers['title'] }}</h2><p>{{ $entry->answers['words'] }} words</p>
@else
@foreach(config('calls.fellowship.steps') as $fields)
@foreach($fields as $key=>[$label,$type])
@if(is_int($type))
<h3>{{ $label }}</h3><p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $entry->answers[$key] }}</p>
@endif
@endforeach
@endforeach
@endif
<a class="btn primary" href="/admin/calls/entry/{{ $entry->id }}/file">Download {{ $kind==='essay'?'Word essay':'CV' }}</a>
<h2>Individual assessment</h2>
<p>Score each criterion from 0 (no evidence) to 5 (exceptional). A 3 means clear, relevant evidence. Record what supports your scores. Consider the opportunities available to the applicant. Do not reward institutional prestige or a formal title.</p>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
<form method="post">@csrf
@foreach(config("calls.$kind.criteria") as $key=>[$label,$weight,$hint])
<div class="field"><label for="{{ $key }}">{{ $label }} · {{ $weight }}%<br>{{ $hint }}</label>
<input class="inp" style="max-width:7em" id="{{ $key }}" type="number" min="0" max="5" required name="{{ $key }}" value="{{ old($key,$scores[$key]??'') }}"></div>
@endforeach
<label for="notes">Evidence, reservations and follow-up questions</label>
<textarea class="inp" name="notes" id="notes" required maxlength="2000">{{ old('notes',$review?->notes) }}</textarea>
<button class="btn primary">Save assessment</button></form>
<details><summary>Applicant and contact details</summary>
@foreach($entry->answers as $key=>$value)
@if(in_array($key,['name','email','place','referee','ref_email','relationship']))
<p>{{ ucfirst(str_replace('_',' ',$key)) }} — {{ $value }}</p>
@endif
@endforeach
</details>
@endsection