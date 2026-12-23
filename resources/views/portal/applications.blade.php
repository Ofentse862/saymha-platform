@extends('layouts.portal')@section('title','My Applications')
@section('content')<h1>My Applications</h1>
@php($calls=\App\Models\CallEntry::with('payment')->where('user_id',auth()->id())->get())
@foreach($calls as $call)
<p><a href="/apply/{{ $call->kind }}">{{ config('calls.'.$call->kind.'.title') }}</a> · {{ !$call->submitted_at?'Draft':($call->payment_id?'Payment '.$call->payment->status:'Submitted') }}</p>
@endforeach
<p><a href="/opportunities">Explore opportunities</a></p>
@if($apps->isEmpty() && $calls->isEmpty())<div class="empty"><h2>No applications yet</h2><p class="muted">Applications you start appear here, so you can continue a draft or follow a decision.</p><p><a class="btn line" href="/apply/volunteer">Apply to volunteer</a> <a class="btn line" href="/apply/membership">Apply for membership</a></p></div>@elseif($apps->isNotEmpty())
<table class="t"><thead><tr><th>Application</th><th>Reference</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($apps as $a)<tr><td>{{ $a->kindLabel() }}: {{ config('applications.'.$a->kind.'.title') }}</td><td>{{ $a->reference ?? 'Not yet submitted' }}</td><td>{{ $a->statusLabel() }}</td>
<td>@if($a->isEditableByApplicant())<a href="/my-saymha/applications/{{ $a->id }}/edit/1">Continue</a>@else<a href="/my-saymha/applications/{{ $a->id }}">View</a>@endif</td></tr>@endforeach</tbody></table>@endif
@endsection
