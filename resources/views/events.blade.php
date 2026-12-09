@extends('layouts.site')@section('title','Events')
@section('content')<main id="main"><div class="pagehead"><div class="wrap"><h1>Events</h1><p class="lead">Seminars, workshops and gatherings hosted or supported by SAYMHA.</p></div></div>
<section class="s"><div class="wrap">@forelse($events as $e)<article class="formcard" style="margin-bottom:12px"><h2>{{ $e->title }}</h2><p class="small muted">@if(!empty($e->data['starts_at'])){{ \Illuminate\Support\Carbon::parse($e->data['starts_at'])->format('j F Y, H:i') }}@endif @if(!empty($e->data['venue'])) · {{ $e->data['venue'] }}@endif</p><p>{{ $e->data['summary'] ?? '' }}</p>@if(!empty($e->data['registration_url']) && str_starts_with($e->data['registration_url'],'https://'))<p><a class="btn primary" href="{{ $e->data['registration_url'] }}" rel="noopener">Register</a></p>@endif</article>
@empty<p>There are no events scheduled at present. Announcements will be published here.</p>@endforelse</div></section></main>
@endsection
