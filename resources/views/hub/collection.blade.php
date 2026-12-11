@extends('layouts.site')@section('title',$c['name'].' · Open Learning')@section('description',$c['lead'])
@section('content')
<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / <a href="/oli">Open Learning</a> / {{ $c['name'] }}</div><span class="tag" style="margin-top:18px">Learning Collection</span><h1>{{ $c['name'] }}</h1><p class="lead">{{ $c['lead'] }}</p></div><figure class="ph" style="aspect-ratio:4/3"><img src="/photos/{{ $c['photo'] }}.jpg" alt="" loading="lazy"></figure></div></div>
<section class="s"><div class="wrap"><div class="sechead"><h2>Courses in this collection</h2><p>These courses are free and self-paced. Each has modules, lessons, knowledge checks and a final assessment, and progress is saved to your account.</p></div>
 @if($courses->isNotEmpty())<div class="x-grid x-rv-group">@foreach($courses as $co)@include('hub._course-card', ['c' => $co])@endforeach</div>
 @else<div class="x-empty"><h3>No course is published in this collection yet</h3><p>See the other collection or the certificate courses.</p><div class="acts"><a class="btn primary" href="/courses">Certificate courses</a></div></div>@endif</div></section>
</main>
@endsection
