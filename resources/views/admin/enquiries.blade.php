@extends('layouts.admin')@section('title','Enquiries')
@section('content')<h1>Enquiries</h1>
@forelse($items as $e)<div class="formcard" style="margin-bottom:10px"><p><b>{{ $e->name }}</b> · {{ $e->email }}@if($e->organisation) · {{ $e->organisation }}@endif · {{ ucfirst($e->kind) }}@if($e->subject) · {{ $e->subject }}@endif<br><span class="small muted">{{ $e->created_at->format('j M Y H:i') }} · {{ ucwords(str_replace('_',' ',$e->status)) }}</span></p><p>{{ $e->message }}</p>
<form method="post" action="/admin/enquiries/{{ $e->id }}" style="display:flex;gap:6px">@csrf @foreach(['new'=>'New','in_progress'=>'In progress','closed'=>'Closed'] as $k=>$l)<button class="btn line small" name="status" value="{{ $k }}">{{ $l }}</button>@endforeach</form></div>@empty<p class="muted">No enquiries.</p>@endforelse
{{ $items->links() }}
@endsection
