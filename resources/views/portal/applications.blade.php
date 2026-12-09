@extends('layouts.portal')@section('title','My Applications')
@section('content')<h1>My Applications</h1>
@if($apps->isEmpty())<p class="muted">You have not started any applications. <a href="/apply/membership">Apply for membership</a> or <a href="/apply/volunteer">apply to volunteer</a>.</p>@else
<table class="t"><thead><tr><th>Application</th><th>Reference</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($apps as $a)<tr><td>{{ config('applications.'.$a->kind.'.title') }}</td><td>{{ $a->reference ?? 'Not yet submitted' }}</td><td>{{ ucwords(str_replace('_',' ',$a->status)) }}</td>
<td>@if($a->isEditableByApplicant())<a href="/my-saymha/applications/{{ $a->id }}/edit/1">Continue</a>@else<a href="/my-saymha/applications/{{ $a->id }}">View</a>@endif</td></tr>@endforeach</tbody></table>@endif
@endsection
