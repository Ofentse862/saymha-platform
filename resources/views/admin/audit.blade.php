@extends('layouts.admin')@section('title','Audit log')
@section('content')<h1>Audit log</h1>
<form method="get" class="toolbar"><label class="sr" for="a">Action begins with</label><input id="a" class="inp" name="action" value="{{ request('action') }}" placeholder="Action, for example payment"><label class="sr" for="ac">Actor email</label><input id="ac" class="inp" name="actor" value="{{ request('actor') }}" placeholder="Actor email"><button class="btn primary small">Filter</button><a class="btn line small" href="/admin/audit?{{ http_build_query(request()->query()+['export'=>'csv']) }}">Export CSV</a></form>
<table class="t"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Subject</th></tr></thead><tbody>@forelse($rows as $r)<tr><td>{{ $r->created_at }}</td><td>{{ $r->actor_email ?? 'System' }}</td><td>{{ $r->action }}</td><td>{{ $r->subject_type }} {{ $r->subject_id }}</td></tr>@empty<tr><td colspan="4">No entries match.</td></tr>@endforelse</tbody></table>
{{ $rows->links() }}
@endsection
