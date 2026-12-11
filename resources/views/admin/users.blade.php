@extends('layouts.admin')@section('title','Users and roles')
@section('content')<h1>Users and roles</h1>
<form method="get" style="margin:0 0 16px;display:flex;gap:8px"><input class="inp" name="q" value="{{ $q }}" placeholder="Search name or email" aria-label="Search name or email"><button class="btn line">Search</button></form>
<table class="t"><thead><tr><th>Person</th><th>Relationships</th><th>Roles</th><th>Status</th><th>Change</th></tr></thead><tbody>
@foreach($users as $u)<tr><td>{{ $u->name }}<br><span class="small muted">{{ $u->email }}</span></td><td>{{ $u->relationships->map(fn($r)=>$r->kind.' ('.$r->status.')')->implode(', ') ?: 'None' }}</td><td>{{ $u->roles->pluck('label')->implode(', ') ?: 'None' }}</td><td>{{ ucfirst($u->status) }}</td>
<td><form method="post" action="/admin/users/{{ $u->id }}/role" style="display:flex;gap:6px;flex-wrap:wrap">@csrf<select class="inp" name="role" aria-label="Role for {{ $u->name }}">@foreach($roles as $r)<option value="{{ $r->key }}">{{ $r->label }}</option>@endforeach</select><button class="btn line small" name="op" value="grant">Grant</button><button class="btn line small" name="op" value="revoke">Revoke</button></form>
<form method="post" action="/admin/users/{{ $u->id }}/status" style="margin-top:6px">@csrf<input type="hidden" name="status" value="{{ $u->status==='active'?'suspended':'active' }}"><button class="btn line small">{{ $u->status==='active'?'Suspend':'Reactivate' }}</button></form></td></tr>@endforeach</tbody></table>
@endsection
