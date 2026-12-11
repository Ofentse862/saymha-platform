@extends('layouts.admin')@section('title','Audit log')
@section('content')<h1>Audit log</h1><table class="t"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Subject</th></tr></thead><tbody>@foreach($rows as $r)<tr><td>{{ $r->created_at }}</td><td>{{ $r->actor_email ?? 'System' }}</td><td>{{ $r->action }}</td><td>{{ $r->subject_type }} {{ $r->subject_id }}</td></tr>@endforeach</tbody></table>
{{ $rows->links() }}
@endsection
