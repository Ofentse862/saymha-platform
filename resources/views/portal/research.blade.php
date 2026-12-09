@extends('layouts.portal')@section('title','My Research')
@section('content')<h1>My Research</h1><p><a class="btn primary" href="/apply/research">Start a Submission</a></p>
@forelse($subs as $a)<div class="formcard" style="margin-bottom:10px"><h2>{{ $a->data['title'] ?? 'Untitled submission' }}</h2><p>{{ $a->reference ?? 'Draft' }} · {{ ucwords(str_replace('_',' ',$a->status)) }} · @if($a->isEditableByApplicant())<a href="/my-saymha/applications/{{ $a->id }}/edit/1">Continue</a>@else<a href="/my-saymha/applications/{{ $a->id }}">View</a>@endif</p></div>@empty<p class="muted">You have no submissions yet.</p>@endforelse
@endsection
