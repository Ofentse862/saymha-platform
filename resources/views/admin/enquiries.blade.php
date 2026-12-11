@extends('layouts.admin')@section('title','Enquiries')
@section('content')<h1>Enquiries</h1>
<form method="get" class="toolbar"><label class="sr" for="q">Search</label><input id="q" class="inp" name="q" value="{{ $q }}" placeholder="Search name, email or message">
<label class="sr" for="kind">Kind</label><select id="kind" class="inp" name="kind"><option value="">Any kind</option>@foreach(['contact'=>'General','partnership'=>'Partnership','research'=>'Research collaboration'] as $k=>$l)<option value="{{ $k }}" @selected(request('kind')===$k)>{{ $l }}</option>@endforeach</select>
<label class="sr" for="st">Status</label><select id="st" class="inp" name="status"><option value="">Any status</option>@foreach(['new'=>'New','in_progress'=>'In progress','closed'=>'Closed'] as $k=>$l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select>
<button class="btn primary small">Filter</button><a class="btn line small" href="/admin/enquiries?{{ http_build_query(request()->query()+['export'=>'csv']) }}">Export CSV</a></form>
@forelse($items as $e)<div class="panel"><p><b>{{ $e->name }}</b> · {{ $e->email }}@if($e->organisation) · {{ $e->organisation }}@endif · {{ ucfirst($e->kind) }}@if($e->subject) · {{ $e->subject }}@endif<br><span class="small muted">{{ $e->created_at->format('j M Y H:i') }} · {{ ucwords(str_replace('_',' ',$e->status)) }}</span></p><p>{{ $e->message }}</p>
<form method="post" action="/admin/enquiries/{{ $e->id }}" class="inline">@csrf @foreach(['new'=>'New','in_progress'=>'In progress','closed'=>'Closed'] as $k=>$l)<button class="btn line small" name="status" value="{{ $k }}" @disabled($e->status===$k)>{{ $l }}</button>@endforeach</form></div>@empty<div class="empty"><h2>No enquiries</h2><p class="muted">Messages sent through the contact and partnership forms appear here.</p></div>@endforelse
{{ $items->links() }}
@endsection
