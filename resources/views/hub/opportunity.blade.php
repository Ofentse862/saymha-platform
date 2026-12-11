@extends('layouts.site')@php($d = $o->data)@section('title',$o->title)@section('description',\Illuminate\Support\Str::limit($d['summary'] ?? '', 150))
@section('content')
@php($apply = \App\Support\Hub::applyUrl($o))
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/opportunities">Opportunities Hub</a> / {{ $d['category'] ?? 'Opportunity' }}</div><div class="x-meta" style="margin-top:18px"><span class="tag">{{ $d['category'] ?? '' }}</span>@include('hub._status', ['o' => $o])</div><h1>{{ $o->title }}</h1><p class="lead">{{ $d['summary'] ?? '' }}</p></div></div></div>
<div class="x-progress" data-progress aria-hidden="true"></div>
<section class="s" style="padding-top:44px"><div class="wrap"><div class="side-layout right wide">
 <div class="prose">
  @foreach(['background' => 'Background', 'purpose' => 'Purpose', 'responsibilities' => 'Responsibilities and participation expectations', 'eligibility' => 'Eligibility', 'requirements' => 'Requirements', 'process' => 'How to apply'] as $k => $h)
   @if(! empty($d[$k]))<h2 id="{{ $k }}" style="margin-top:{{ $loop->first ? 0 : 44 }}px">{{ $h }}</h2>@foreach(preg_split('/\R\s*\R/', trim($d[$k])) as $para)<p>{{ $para }}</p>@endforeach @endif
  @endforeach
  @if(! empty($d['important_dates']))<h2 id="dates" style="margin-top:44px">Important dates</h2><ul class="ticks">@foreach(array_filter(array_map('trim', preg_split('/\R/', $d['important_dates']))) as $line)<li>{{ $line }}</li>@endforeach</ul>@endif
  @if($faqs = \App\Support\Hub::faqs($o))<h2 id="faq" style="margin-top:44px">Frequently asked questions</h2><div class="x-faq">@foreach($faqs as [$qn, $an])<details><summary>{{ $qn }}</summary><p>{{ $an }}</p></details>@endforeach</div>@endif
 </div>
 <aside class="enrol x-sticky" aria-label="Opportunity summary">
  <dl class="x-facts">
   <div><dt>Status</dt><dd>{{ \App\Support\Hub::status($o) }}</dd></div>
   @if(! empty($d['deadline']))<div><dt>Application deadline</dt><dd><time datetime="{{ $d['deadline'] }}">{{ \Carbon\Carbon::parse($d['deadline'])->format('j F Y') }}</time></dd></div>@endif
   @if(! empty($d['opens']))<div><dt>Opens</dt><dd><time datetime="{{ $d['opens'] }}">{{ \Carbon\Carbon::parse($d['opens'])->format('j F Y') }}</time></dd></div>@endif
   @if(! empty($d['eligibility_summary']))<div><dt>Who can apply</dt><dd>{{ $d['eligibility_summary'] }}</dd></div>@endif
   @if(! empty($d['programme']))<div><dt>Related programme</dt><dd>{{ $d['programme'] }}</dd></div>@endif
  </dl>
  @if($apply)<a class="btn primary" href="{{ $apply }}" style="width:100%;justify-content:center"@if(str_starts_with($apply, 'https://')) rel="noopener noreferrer"@endif>{{ ['volunteer' => 'Apply to volunteer', 'membership' => 'Apply for membership', 'research' => 'Submit research', 'editorial' => 'Submit to the Editorial Office', 'fellowship' => 'Apply now', 'enquiry' => 'Make an enquiry'][$d['apply_kind'] ?? ''] ?? 'Apply now' }}</a><p class="small muted" style="margin-top:12px">You will be asked to sign in or create an account. Your application is saved as a draft until you submit it, and you can follow its status in My SAYMHA.</p>
  @else<p class="small"><b>{{ \App\Support\Hub::status($o) === 'Upcoming' ? 'This call has not opened yet.' : 'This call is not accepting applications.' }}</b> @if(\App\Support\Hub::status($o) === 'Upcoming' && ! empty($d['opens']))It opens on {{ \Carbon\Carbon::parse($d['opens'])->format('j F Y') }}.@endif</p><a class="btn line" href="/opportunities?status=Open" style="width:100%;justify-content:center">See open opportunities</a>@endif
 </aside>
</div></div></section>
@if($related->isNotEmpty())<section class="s tint"><div class="wrap"><div class="sechead"><h2>Related opportunities</h2></div><div class="x-grid">@foreach($related as $r)@include('hub._opp-card', ['o' => $r])@endforeach</div></div></section>@endif
</main>
@endsection
