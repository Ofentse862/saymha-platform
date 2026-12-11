@extends('layouts.portal')
@section('title','Notifications')
@section('content')
<h1>Notifications</h1>
@forelse($items as $n)
<div class="panel" @if(in_array($n->id,$unread,true)) style="border-left:5px solid var(--orange)" @endif>
<p>@if(in_array($n->id,$unread,true))<span class="pill pending">New</span> @endif{{ $n->data['headline'] ?? 'Notification' }}</p>
<p class="small muted">{{ $n->created_at->format('j M Y H:i') }}
@if(!empty($n->data['url'])) · <a href="{{ $n->data['url'] }}">Open</a> @endif
@if(!empty($n->data['application_id'])) · <a href="/my-saymha/applications/{{ $n->data['application_id'] }}">View</a> @endif
</p>
</div>
@empty
<div class="empty"><h2>No notifications</h2><p class="muted">Updates about your applications and courses appear here.</p></div>
@endforelse
{{ $items->links() }}
@endsection
