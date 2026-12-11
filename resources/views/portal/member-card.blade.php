@extends('layouts.portal')@section('title','Member card')
@section('content')<h1>Member card</h1>
<div class="mcard"><img src="/img/primary_reversed.svg" alt="SAYMHA" style="height:84px"><div><p class="mk">Member</p><p class="mn">{{ $u->name }}</p><p class="mk">Member number</p><p class="mv">{{ $rel->member_number }}</p><p class="mk">Valid until</p><p class="mv">{{ $rel->expires_at?->format('j F Y') }}</p></div></div>
<p class="small muted">Anyone can confirm this card at <b>/verify-member/{{ $rel->member_number }}</b>. <button class="btn line small" onclick="window.print()">Print</button></p>
@endsection
