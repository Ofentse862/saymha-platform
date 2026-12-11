@extends('layouts.admin')@section('title','Users and roles')
@php($me=auth()->user())
@section('content')<h1>Users and roles</h1>
<form method="get" class="toolbar"><label class="sr" for="q">Search name or email</label><input id="q" class="inp" name="q" value="{{ $q }}" placeholder="Search name or email">
<label class="sr" for="role">Role</label><select id="role" class="inp" name="role"><option value="">Any role</option>@foreach($roles as $r)<option value="{{ $r->key }}" @selected(request('role')===$r->key)>{{ $r->label }}</option>@endforeach</select>
<label class="sr" for="relationship">Relationship</label><select id="relationship" class="inp" name="relationship"><option value="">Any relationship</option>@foreach(['membership'=>'Member','volunteer'=>'Volunteer'] as $k=>$l)<option value="{{ $k }}" @selected(request('relationship')===$k)>{{ $l }}</option>@endforeach</select>
<label class="sr" for="status">Status</label><select id="status" class="inp" name="status"><option value="">Any status</option>@foreach(['active','suspended','closed'] as $s)<option @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select>
<button class="btn primary small">Filter</button>@if($me->hasPermission('users.manage'))<a class="btn line small" href="/admin/users.csv?{{ http_build_query(request()->query()) }}">Export CSV</a>@endif</form>
<table class="t"><thead><tr><th>Person</th><th>Relationships</th><th>Roles</th><th>Status</th>@if($me->hasPermission('users.manage'))<th>Change</th>@endif</tr></thead><tbody>
@forelse($users as $u)<tr><td><a href="/admin/users/{{ $u->id }}">{{ $u->name }}</a><br><span class="small muted">{{ $u->email }}</span></td><td>{{ $u->relationships->map(fn($r)=>$r->kind.' ('.str_replace('_',' ',$r->status).')')->implode(', ') ?: 'None' }}</td><td>{{ $u->roles->pluck('label')->implode(', ') ?: 'None' }}</td><td><span class="pill {{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
@if($me->hasPermission('users.manage'))<td><form method="post" action="/admin/users/{{ $u->id }}/role" class="inline">@csrf<select class="inp" name="role" aria-label="Role for {{ $u->name }}">@foreach($roles as $r)<option value="{{ $r->key }}">{{ $r->label }}</option>@endforeach</select><button class="btn line small" name="op" value="grant">Grant</button><button class="btn line small" name="op" value="revoke">Revoke</button></form>
<form method="post" action="/admin/users/{{ $u->id }}/status" style="margin-top:6px">@csrf<input type="hidden" name="status" value="{{ $u->status==='active'?'suspended':'active' }}"><button class="btn line small">{{ $u->status==='active'?'Suspend':'Reactivate' }}</button></form></td>@endif</tr>
@empty<tr><td colspan="5">No accounts match.</td></tr>@endforelse</tbody></table>{{ $users->links() }}
@endsection
