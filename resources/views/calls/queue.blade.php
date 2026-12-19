@extends('layouts.admin')
@section('title','Review submissions')
@section('content')
<h1>{{ config("calls.$kind.title") }}</h1>
<p>{{ $rows->total() }} submissions eligible for review. Scores are averages out of 100. Compare evidence and resolve differences before shortlisting.</p>
<table class="t"><thead><tr><th>Reference</th><th>Submitted</th><th>Reviews</th><th>Mean</th></tr></thead><tbody>
@forelse($rows as $row)
<tr><td><a href="/admin/calls/entry/{{ $row->id }}">{{ $row->reference }}</a></td><td>{{ $row->submitted_at->timezone('Africa/Johannesburg')->format('j M Y') }}</td><td>{{ $row->reviews }}</td><td>{{ $row->reviews ? round($row->average,1) : 'Awaiting review' }}</td></tr>
@empty
<tr><td colspan="4">No submissions ready for review.</td></tr>
@endforelse
</tbody></table>{{ $rows->links() }}
@endsection