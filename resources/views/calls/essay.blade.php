@extends('layouts.site')
@section('title','Youth Mental Health Essay Competition')
@section('description','Write about access to youth mental health support in South Africa. R10,000 first prize, R5,000 second and R2,000 third. R50 entry fee.')
@section('content')
@include('calls.style')
@php($deadline=\App\Models\CallEntry::deadline('essay'))
<main id="main" class="wrap call">
<p class="eyeline"><a href="/opportunities">Opportunities</a> / Essay competition 2027</p>
<div class="spread"><article>
<h1>After asking for help</h1>
<p class="lead">A learner tells a teacher they need support. A student reaches the front of a waiting list, only to find the appointment costs more than they can afford. What happens between asking for help and receiving it?</p>
<h2>The essay question</h2>
<p><strong>Which barrier most urgently needs to change for young people in South Africa to receive mental health support, and who should be responsible for changing it?</strong></p>
</article><aside class="brief"><h2>R17,000 in prizes</h2>
<p>First prize <strong>R10,000</strong><br>Second prize <strong>R5,000</strong><br>Third prize <strong>R2,000</strong></p>
<strong>R50 per entry</strong>
<p>Closing date<br>{{ $deadline->format('j F Y') }} · 23:59 SAST</p>
@if(!$deadline->isPast() && !\App\Models\CallEntry::payable())<p>Drafts are available. Paid entries are not yet open.</p>@endif
@include('calls.links',['kind'=>'essay'])
</aside></div>
<h2>Write for a reader who can act</h2>
<p>Choose one setting you know well. Trace a specific barrier, consider a credible objection to your argument and propose one practical change. Explain how young people would know the change had worked. Support your argument with evidence from South Africa.</p>
<h2>Entry rules</h2>
<ul>
<li>Open to people aged 18 and over based in South Africa. One individual entry per person.</li>
<li>Submit an original, unpublished essay in English of 1,200–1,800 words, excluding references. Credit sources consistently. Generative AI assistance and plagiarism are prohibited.</li>
<li>Upload a completed Word document (.docx, up to 5 MB). Include your title and word count. Remove your name and identifying information from the text and document properties. Protect other people’s privacy.</li>
<li>Review the file before confirming. The document locks at confirmation. Complete the R50 Paystack payment before closing. Your entry is eligible only once SAYMHA verifies payment.</li>
<li>You retain copyright. SAYMHA will seek separate permission for publication. Ineligible or duplicate entries may be disqualified.</li>
</ul>
<h2>Judging</h2>
<p>Judges assess each essay on merit. The three highest scoring eligible essays receive the prizes. Ties are resolved by argument score, then evidence score, then a further panel review. SAYMHA will contact winners by account email after judging.</p>
@foreach(config('calls.essay.criteria') as [$label,$weight,$hint])
<details><summary>{{ $label }} · {{ $weight }}%</summary><p>{{ $hint }}</p></details>
@endforeach
<p>For payment issues, duplicate charges or refund requests, <a href="/contact">contact SAYMHA</a> with your entry reference. This competition is independent of the free Fellowship.</p>
@include('calls.links',['kind'=>'essay'])
</main>
@endsection