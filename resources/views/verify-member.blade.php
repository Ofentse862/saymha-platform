@extends('layouts.site')@section('title','Verify a member')
@section('content')<main id="main"><div class="wrap" style="padding-top:48px;padding-bottom:48px;max-width:720px"><h1>Verify a member</h1>
@if($rel && $rel->status==='active' && $rel->expires_at?->isFuture())<p class="okmsg">This is a current SAYMHA member.</p><p><b>{{ $rel->user->first_name }} {{ mb_substr((string) $rel->user->surname, 0, 1) }}.</b> holds membership number {{ $rel->member_number }}, valid until {{ $rel->expires_at->format('j F Y') }}.</p>
@else<p>No current membership matches this number.</p>@endif</div></main>
@endsection
