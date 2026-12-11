@extends('layouts.admin')@section('title','Volunteer roles')
@section('content')<h1>Volunteer roles</h1>
<p class="subnav"><a href="/admin/volunteers">Register</a> · <a href="/admin/volunteers/roles" aria-current="page">Published roles</a> · <a href="/admin/volunteers/hours">Hours to confirm</a></p>
<p class="muted lede">Only roles with the status Open appear on the public Opportunities page. Nothing is listed until a coordinator publishes it.</p>
<p><a class="btn primary small" href="/admin/volunteers/roles/new">Add a role</a></p>
<table class="t"><thead><tr><th>Role</th><th>Area</th><th>Status</th><th>Closes</th><th></th></tr></thead><tbody>@forelse($roles as $r)<tr><td>{{ $r->title }}</td><td>{{ $r->departmentName() }}</td><td><span class="pill {{ $r->status==='open'?'active':'pending' }}">{{ ucfirst($r->status) }}</span></td><td>{{ $r->closes_on?->format('j M Y') }}</td><td><a href="/admin/volunteers/roles/{{ $r->id }}">Edit</a></td></tr>@empty<tr><td colspan="5">No roles yet.</td></tr>@endforelse</tbody></table>
@endsection
