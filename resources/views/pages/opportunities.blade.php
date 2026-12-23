@extends('layouts.site')
@section('title','Opportunities')
@section('description','Explore the 2027 Fellowship, volunteer with SAYMHA or enter the Youth Mental Health Essay Competition.')
@section('content')
@include('calls.style')
<main id="main" class="wrap call">
<p class="eyeline"><a href="/">Home</a> / Take part</p>
<h1>Opportunities</h1>
<p class="lead">Explore youth mental health through research, writing and community work in South Africa.</p>
@foreach([
['fellowship','Class of 2027',config('calls.fellowship.title'),'Join 25 Fellows for eight months of mentorship, policy work and an independent or collaborative project.',\App\Models\CallEntry::deadline('fellowship')->isPast()?'Applications closed':'Apply by 31 January 2027'],
['volunteer','Volunteer','Volunteer with SAYMHA','Facilitate school workshops, work on research or contribute to publications, events and operations.','Two ways to apply'],
['essay','Competition',config('calls.essay.title'),'What should happen after a young person asks for help? Write an essay on access to support in South Africa.','R17,000 in prizes · R50 entry']
] as [$slug,$type,$title,$text,$note])
<article class="listing"><span class="eyeline">{{ $type }}</span><div><h2><a href="/opportunities/{{ $slug }}">{{ $title }}</a></h2><p>{{ $text }}</p><strong>{{ $note }}</strong></div><a class="btn primary" href="/opportunities/{{ $slug }}" aria-label="View {{ $title }}">View details →</a></article>
@endforeach
<p>Explore <a href="/research#opportunities">research opportunities</a> and <a href="/partnerships">institutional partnerships</a>.</p>
</main>
@endsection