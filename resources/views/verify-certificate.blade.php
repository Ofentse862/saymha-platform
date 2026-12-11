@extends('layouts.site')@section('title','Verify a certificate')
@section('content')<main id="main"><div class="wrap" style="padding-top:48px;padding-bottom:48px;max-width:720px"><h1>Verify a certificate</h1>
@if($c && !$c->revoked_at)<p class="okmsg">This is a genuine SAYMHA certificate.</p><p><b>{{ $c->user->first_name }} {{ mb_substr((string) $c->user->surname, 0, 1) }}.</b> completed <b>{{ $c->course->title }}</b> on {{ $c->issued_at->format('j F Y') }}.</p><p class="small muted">Reference {{ $c->reference }}</p><p class="small muted">An institutional certificate of SAYMHA. It is not an accredited qualification.</p>
@elseif($v && !$v->revoked_at)<p class="okmsg">This is a genuine SAYMHA certificate of contribution.</p><p><b>{{ $v->user->first_name }} {{ mb_substr((string) $v->user->surname, 0, 1) }}.</b> contributed {{ rtrim(rtrim(number_format((float)$v->hours,2),'0'),'.') }} confirmed volunteer hours between {{ $v->period_from->format('j F Y') }} and {{ $v->period_to->format('j F Y') }}.</p><p class="small muted">Reference {{ $v->reference }}</p>
@else<p>No valid certificate matches this reference.</p>@endif</div></main>
@endsection
