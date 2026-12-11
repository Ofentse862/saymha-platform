@extends('layouts.admin')@section('title','Volunteer role')
@section('content')<p class="small"><a href="/admin/volunteers/roles">Volunteer roles</a></p><h1>{{ $role ? 'Edit role' : 'Add a role' }}</h1>
<form method="post" action="/admin/volunteers/roles{{ $role ? '/'.$role->id : '' }}" class="stack panel">@csrf
<label>Title<input class="inp" name="title" required maxlength="190" value="{{ old('title',$role->title ?? '') }}"></label>
<label>Area<select class="inp" name="department" required>@foreach(config('volunteering.departments') as $k=>$d)<option value="{{ $k }}" @selected(old('department',$role->department ?? '')===$k)>{{ $d['name'] }}</option>@endforeach</select></label>
<label>Description of the role<textarea class="inp area" name="summary" required maxlength="3000">{{ old('summary',$role->summary ?? '') }}</textarea></label>
<label>Requirements<textarea class="inp area" name="requirements" maxlength="3000">{{ old('requirements',$role->requirements ?? '') }}</textarea></label>
<div class="toolbar"><label>Time commitment<select class="inp" name="commitment"><option value="">Not stated</option>@foreach(config('volunteering.commitments') as $c)<option @selected(old('commitment',$role->commitment ?? '')===$c)>{{ $c }}</option>@endforeach</select></label>
<label>Mode<select class="inp" name="mode"><option value="">Not stated</option>@foreach(config('volunteering.modes') as $c)<option @selected(old('mode',$role->mode ?? '')===$c)>{{ $c }}</option>@endforeach</select></label>
<label>Province (if place-based)<input class="inp" name="province" maxlength="60" value="{{ old('province',$role->province ?? '') }}"></label></div>
<div class="toolbar"><label>Status<select class="inp" name="status">@foreach(['draft'=>'Draft (not public)','open'=>'Open (public)','closed'=>'Closed'] as $k=>$l)<option value="{{ $k }}" @selected(old('status',$role->status ?? 'draft')===$k)>{{ $l }}</option>@endforeach</select></label>
<label>Closing date (optional)<input class="inp" type="date" name="closes_on" value="{{ old('closes_on',$role?->closes_on?->format('Y-m-d')) }}"></label></div>
<button class="btn primary">Save role</button></form>
@endsection
