@extends('layouts.site')@php($d = $p->data)@section('title',$p->title)@section('description',\Illuminate\Support\Str::limit($d['summary'] ?? '', 150))
@section('content')
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/programmes">Programmes</a> / {{ $p->title }}</div><div class="x-meta" style="margin-top:18px"><span class="tag">{{ $d['nature'] ?? 'Programme' }}</span><span class="x-status x-open"><span class="x-dot" aria-hidden="true"></span>{{ $d['programme_status'] ?? 'Ongoing' }}</span>@if(\App\Support\Hub::illustrative($p))<span class="x-illus">Illustrative record</span>@endif</div><h1>{{ $p->title }}</h1><p class="lead">{{ $d['summary'] ?? '' }}</p></div></div></div>
<section class="s" style="padding-top:44px"><div class="wrap"><div class="side-layout right wide"><div class="prose">
@foreach(['objectives' => 'Purpose and objectives', 'target_population' => 'Who takes part', 'activities' => 'Activities', 'participation' => 'Participation requirements'] as $k => $h)@if(! empty($d[$k]))<h2 style="margin-top:{{ $loop->first ? 0 : 44 }}px">{{ $h }}</h2>@foreach(preg_split('/\R\s*\R/', trim($d[$k])) as $para)<p>{{ $para }}</p>@endforeach @endif @endforeach
</div><aside class="enrol"><dl class="x-facts"><div><dt>Status</dt><dd>{{ $d['programme_status'] ?? 'Ongoing' }}</dd></div><div><dt>Type</dt><dd>{{ $d['nature'] ?? 'Programme' }}</dd></div></dl><a class="btn primary" href="/opportunities" style="width:100%;justify-content:center">See related opportunities</a></aside></div></div></section>
@if($related->isNotEmpty())<section class="s tint"><div class="wrap"><div class="sechead"><h2>Opportunities in this programme</h2></div><div class="x-grid">@foreach($related as $o)@include('hub._opp-card', ['o' => $o])@endforeach</div></div></section>@endif
</main>
@endsection
