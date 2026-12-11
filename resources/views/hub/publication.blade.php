@extends('layouts.site')@php($d = $p->data)@section('title',$p->title)@section('description',\Illuminate\Support\Str::limit($d['summary'] ?? '', 150))
@section('content')
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/editorial">Editorial Office</a> / {{ $d['pub_kind'] ?? 'Publication' }}</div><div class="x-meta" style="margin-top:18px"><span class="tag">{{ $d['pub_kind'] ?? '' }}</span><span class="x-status x-open">{{ $d['pub_status'] ?? '' }}</span>@if(\App\Support\Hub::illustrative($p))<span class="x-illus">Illustrative record</span>@endif</div><h1>{{ $p->title }}</h1><p class="lead">{{ $d['summary'] ?? '' }}</p></div></div></div>
<section class="s" style="padding-top:44px"><div class="wrap"><div class="side-layout right wide"><div class="prose">
 @foreach(['theme' => 'Editorial theme', 'call' => 'Call for contributions', 'requirements' => 'Chapter and article requirements', 'guidelines' => 'Contributor guidelines', 'process' => 'Editorial process', 'updates' => 'Publication updates'] as $k => $h)@if(! empty($d[$k]))<h2 style="margin-top:{{ $loop->first ? 0 : 44 }}px">{{ $h }}</h2>@foreach(preg_split('/\R\s*\R/', trim($d[$k])) as $para)<p>{{ $para }}</p>@endforeach @endif @endforeach
</div><aside class="enrol"><dl class="x-facts"><div><dt>Stage</dt><dd>{{ $d['pub_status'] ?? '' }}</dd></div>@if(! empty($d['deadline']))<div><dt>Submission deadline</dt><dd><time datetime="{{ $d['deadline'] }}">{{ \Carbon\Carbon::parse($d['deadline'])->format('j F Y') }}</time></dd></div>@endif</dl>
@if(($d['pub_status'] ?? '') === 'Call for contributions open')<a class="btn primary" href="/apply/editorial?for={{ $p->id }}" style="width:100%;justify-content:center">Submit a chapter or article</a>@else<p class="small">This initiative is not receiving submissions at its current stage.</p>@endif</aside></div></div></section>
</main>
@endsection
