@extends('layouts.admin')@section('title',$cfg['label'])
@section('content')<h1>{{ $cfg['label'] }}</h1><p><a class="btn primary" href="/admin/records/{{ $type }}/new">Add record</a></p>
<table class="t"><thead><tr><th>Title</th><th>Status</th><th>Updated</th><th></th></tr></thead><tbody>@forelse($rows as $x)<tr><td>{{ $x->title }}</td><td>{{ ucfirst($x->status) }}</td><td>{{ $x->updated_at->format('j M Y') }}</td><td><a href="/admin/records/{{ $type }}/{{ $x->id }}">Edit</a></td></tr>@empty<tr><td colspan="4">No records yet.</td></tr>@endforelse</tbody></table>
@endsection
