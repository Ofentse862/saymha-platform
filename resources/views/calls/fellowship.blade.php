@extends('layouts.site')
@section('title','Emerging Leaders in Youth Mental Health Fellowship')
@section('description','Apply for one of 25 places in the SAYMHA Fellowship. March to October 2027, free of charge. Applications close 31 January 2027.')
@section('content')
@include('calls.style')
<main id="main" class="wrap call">
<p class="eyeline"><a href="/opportunities">Opportunities</a> / Class of 2027</p>
<div class="spread"><article>
<h1>Emerging Leaders in Youth Mental Health Fellowship</h1>
<p class="lead">Join a national cohort of 25 Fellows to examine how young people access support, with a focus on South Africa. Work with mentors, develop policy recommendations and present your own project at the Annual Fellows’ Symposium.</p>
@include('calls.links',['kind'=>'fellowship'])
</article><aside class="brief"><h2>31 January 2027</h2><strong>Application deadline · 23:59 SAST</strong><p>March–October 2027<br>12–16 hours a month<br>Primarily online · Free participation</p>
@include('calls.docs')
</aside></div>
<h2>Who can apply</h2><p>Applicants from any country are welcome. You must be 18–35 at the start of the programme and able to participate in English, online, with a suitable device and internet connection. All disciplines are welcome. A degree, a leadership title and previous involvement with SAYMHA are optional.</p>
<h2>Eight months with your cohort</h2>
<details open><summary>March – April · Mental health and society</summary><p>Set your development goals and explore the historical and social conditions shaping young people’s lives through lectures and Fellows’ Roundtables.</p></details>
<details><summary>May – June · Research and leadership</summary><p>Evaluate evidence, develop a capstone concept and take part in the Emerging Scholars Colloquium and Executive Leadership Dialogue.</p></details>
<details><summary>July – August · Policy and community engagement</summary><p>Draft a policy brief in the National Youth Mental Health Policy Lab and refine a project with feedback from peers and mentors.</p></details>
<details><summary>September – October · Capstone and Symposium</summary><p>Complete your project and present it at the Symposium. Successful Fellows receive a Certificate of Fellowship and join the Alumni Network.</p></details>
<h2>How selection works</h2>
<p>Prepare a PDF CV and one referee’s contact details. Complete the short responses independently, without generative AI. No separate essay is required. You can save each section and return before the deadline.</p>
<p>Eligibility checks run 1–5 February, followed by assessment on 6–12 February and shortlisting on 13–15 February. Invited applicants take part in group discussions on 16–19 February and interviews on 20–24 February. Final checks and offers follow on 25–28 February.</p>
<details><summary>What the panel assesses</summary><ul>
@foreach(config('calls.fellowship.criteria') as [$label,$weight])
<li>{{ $label }} · {{ $weight }}%</li>
@endforeach
</ul></details>
<p>For confidential adjustments or withdrawal requests, <a href="/contact">write to SAYMHA</a>. Include your reference if available.</p>
@include('calls.links',['kind'=>'fellowship'])
</main>
@endsection