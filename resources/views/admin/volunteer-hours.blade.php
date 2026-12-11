@extends('layouts.admin')@section('title','Volunteer hours')
@section('content')<h1>Volunteer hours</h1>
<p class="subnav"><a href="/admin/volunteers">Register</a> · <a href="/admin/volunteers/roles">Published roles</a> · <a href="/admin/volunteers/hours" aria-current="page">Hours to confirm</a></p>
<p class="small">@foreach(['pending'=>'To confirm','approved'=>'Confirmed','rejected'=>'Not confirmed','all'=>'All'] as $k=>$l)<a href="/admin/volunteers/hours?status={{ $k }}" @if($status===$k) aria-current="true" @endif>{{ $l }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach</p>
<table class="t"><thead><tr><th>Volunteer</th><th>Date</th><th class="num">Hours</th><th>Activity</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($rows as $h)<tr><td><a href="/admin/users/{{ $h->user_id }}">{{ $h->user->name }}</a></td><td>{{ $h->worked_on->format('j M Y') }}</td><td class="num">{{ $h->hours }}</td><td>{{ $h->activity }}@if($h->review_note)<br><span class="small muted">{{ $h->review_note }}</span>@endif</td><td><span class="pill {{ $h->status }}">{{ ucfirst($h->status) }}</span></td>
<td>@if($h->status==='pending')<form method="post" class="inline">@csrf<label class="sr" for="rn{{ $h->id }}">Note</label><input id="rn{{ $h->id }}" class="inp" name="note" placeholder="Note (required to decline)" maxlength="500"><button class="btn primary small" formaction="/admin/volunteers/hours/{{ $h->id }}/approve">Confirm</button><button class="btn danger small" formaction="/admin/volunteers/hours/{{ $h->id }}/reject">Decline</button></form>@endif</td></tr>
@empty<tr><td colspan="6">Nothing here.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}
@endsection
