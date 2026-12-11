@extends('layouts.portal')@section('title','My Certificates')
@section('content')<h1>My Certificates</h1>
@forelse($certs as $c)<div class="formcard" style="margin-bottom:12px"><h2>{{ $c->course->title }}</h2><p>Issued {{ $c->issued_at->format('j F Y') }} · Reference <b>{{ $c->reference }}</b></p><p class="small">Anyone can confirm this certificate at <a href="/verify/{{ $c->reference }}">/verify/{{ $c->reference }}</a>. SAYMHA certificates are institutional certificates and are not accredited qualifications.</p></div>
@empty<div class="empty"><h2>No certificates yet</h2><p class="muted">A certificate appears here when you complete a course and reach the pass mark.</p><p><a class="btn line" href="/courses">Browse the Certificate Courses</a></p></div>@endforelse
@endsection
