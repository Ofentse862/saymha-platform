@extends('layouts.admin')@section('title',$cfg['label'])
@section('content')<h1>{{ $rec ? 'Edit' : 'Add' }} record</h1>
<form method="post" action="/admin/records/{{ $type }}{{ $rec ? '/'.$rec->id : '' }}" class="formcard">@csrf
<div class="field"><label for="title">Title</label><input class="inp" id="title" name="title" value="{{ old('title',$rec->title ?? '') }}" required>@error('title')<p class="errmsg">{{ $message }}</p>@enderror</div>
@foreach($cfg['fields'] as $k=>$f)@php($v=old('data.'.$k,$rec->data[$k] ?? ''))<div class="field"><label for="d-{{ $k }}">{{ $f[0] }}</label>
@if($f[1]==='textarea')<textarea class="inp" id="d-{{ $k }}" name="data[{{ $k }}]" rows="4">{{ $v }}</textarea>
@elseif($f[1]==='select')<select class="inp" id="d-{{ $k }}" name="data[{{ $k }}]"><option value="">Select</option>@foreach($f[2] as $o)<option @selected($v===$o)>{{ $o }}</option>@endforeach</select>
@else<input class="inp" id="d-{{ $k }}" name="data[{{ $k }}]" type="{{ $f[1] }}" value="{{ $v }}">@endif
@error('data.'.$k)<p class="errmsg">{{ $message }}</p>@enderror</div>@endforeach
<div class="field"><label for="status">Status</label><select class="inp" id="status" name="status">@foreach(['draft','published','archived'] as $s)<option value="{{ $s }}" @selected(old('status',$rec->status ?? 'draft')===$s)>{{ ucfirst($s) }}</option>@endforeach</select><p class="hint">Only published records appear on the public site.</p></div>
<div class="formacts"><button class="btn primary">Save</button></div></form>
@endsection
