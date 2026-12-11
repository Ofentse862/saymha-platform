@extends('layouts.admin')@section('title','Learning')
@section('content')<h1>Learning administration</h1>
<h2>Course fees</h2><table class="t"><tbody>@foreach($courses as $c)<tr><td>{{ $c->title }}</td><td><form method="post" action="/admin/courses/{{ $c->id }}/fee" style="display:flex;gap:8px">@csrf R<input class="inp" style="width:90px" name="fee_rands" value="{{ intdiv($c->fee_cents,100) }}"><button class="btn line small">Save</button></form></td></tr>@endforeach</tbody></table>
<h2>Enrolments</h2><table class="t"><thead><tr><th>Learner</th><th>Course</th><th>Status</th><th>Record result</th></tr></thead><tbody>
@foreach($rows as $e)<tr><td>{{ $e->user->name }}</td><td>{{ $e->course->title }}</td><td>{{ ucwords(str_replace('_',' ',$e->status)) }}{{ $e->certificate ? ' · '.$e->certificate->reference : '' }}</td><td>@if($e->status==='active')<form method="post" action="/admin/enrolments/{{ $e->id }}/result" style="display:flex;gap:8px">@csrf<input class="inp" style="width:80px" name="score" placeholder="Score %"><button class="btn line small">Record</button></form>@endif</td></tr>@endforeach</tbody></table>
{{ $rows->links() }}
@endsection
