@extends('layouts.portal')
@section('title','Notifications')
@section('content')
<h1>Notifications</h1>
@forelse($items as $n)
<div class="formcard" style="margin-bottom:10px">
<p>{{ $n->data['headline'] ?? 'Notification' }}</p>
<p class="small muted">{{ $n->created_at->format('j M Y H:i') }}
@if(!empty($n->data['url'])) · <a href="{{ $n->data['url'] }}">Open</a> @endif
@if(!empty($n->data['application_id'])) · <a href="/my-saymha/applications/{{ $n->data['application_id'] }}">View</a> @endif
</p>
</div>
@empty
<p class="muted">You have no notifications.</p>
@endforelse
@endsection
