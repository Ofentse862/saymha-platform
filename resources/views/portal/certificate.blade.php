<!doctype html><html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Certificate {{ $c->reference }} | SAYMHA</title><link rel="stylesheet" href="/css/saymha.css?v={{ substr(md5_file(public_path('css/saymha.css')), 0, 8) }}"></head><body class="certbody">
<main class="cert" id="main"><img src="/img/horizontal.svg" alt="SAYMHA" class="certlogo">
<p class="certkind">{{ $kind==='course' ? 'Certificate of completion' : 'Certificate of contribution' }}</p>
<p class="certlead">This certifies that</p><h1>{{ $c->user->name }}</h1>
@if($kind==='course')<p class="certlead">has completed the SAYMHA certificate course</p><h2>{{ $c->course->title }}</h2><p class="certlead">on {{ $c->issued_at->format('j F Y') }}, reaching a score of {{ $c->enrolment?->score }}%.</p>
@else<p class="certlead">has contributed {{ rtrim(rtrim(number_format((float)$c->hours,2),'0'),'.') }} confirmed volunteer hours @if($c->department)in {{ $c->department }}@endif</p><h2>{{ $c->period_from->format('j F Y') }} to {{ $c->period_to->format('j F Y') }}</h2>@endif
<p class="certref">Reference {{ $c->reference }}<br>Verify at {{ url('/verify/'.$c->reference) }}</p>
<p class="certnote">An institutional certificate of the South African Youth Mental Health Association. It is not an accredited qualification or a professional registration.</p>
<p class="noprint"><button class="btn primary" data-print>Print or save as PDF</button> <a class="btn line" href="/my-saymha/certificates">Back</a></p></main><script src="/js/site.js?v={{ substr(md5_file(public_path('js/site.js')), 0, 8) }}" defer></script></body></html>
