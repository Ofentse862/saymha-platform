@extends('layouts.admin')@section('title','Applications')
@section('content')<h1>Applications</h1>
<p class="small">@foreach(['submitted','under_review','info_required','approved','declined','withdrawn'] as $s)<a href="/admin/applications?status={{ $s }}">{{ ucwords(str_replace('_',' ',$s)) }}</a> · @endforeach<a href="/admin/applications">All</a></p>
<table class="t"><thead><tr><th>Reference</th><th>Applicant</th><th>Type</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
@forelse($apps as $a)<tr><td><a href="/admin/applications/{{ $a->id }}">{{ $a->reference }}</a></td><td>{{ $a->user->name }}</td><td>{{ ucfirst($a->kind) }}</td><td>{{ ucwords(str_replace('_',' ',$a->status)) }}</td><td>{{ $a->submitted_at?->format('j M Y') }}</td></tr>@empty<tr><td colspan="5">No applications.</td></tr>@endforelse</tbody></table>
{{ $apps->links() }}
@endsection
