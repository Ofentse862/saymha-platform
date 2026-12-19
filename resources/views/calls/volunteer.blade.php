@extends('layouts.site')
@section('title','Volunteer applications')
@section('description','Apply to volunteer with SAYMHA using our Google Form or your My SAYMHA account.')
@section('content')
@include('calls.style')
<main id="main" class="wrap call">
<p class="eyeline"><a href="/opportunities">Opportunities</a> / Volunteering</p>
<h1>Volunteer with SAYMHA</h1>
<p class="lead">Help run school workshops, prepare publications, support research or coordinate volunteers. Choose one application route. You only need to apply once.</p>
<div class="spread"><section><h2>Apply with Google Forms</h2>
<p>Use the form here without a SAYMHA account. Google Form responses are handled separately and will not appear in My SAYMHA.</p>
<details><summary>Load the volunteer form on this page</summary>
<iframe title="SAYMHA volunteer application" loading="lazy" style="width:100%;height:78vh;border:0" src="https://docs.google.com/forms/d/e/1FAIpQLSeYjyZDUX_MUaAMjYjsu2C0kTX1hOxN8F3gRRlBWbwsMuPhXw/viewform?embedded=true"></iframe>
</details>
<a href="https://forms.gle/5mjKFyp6PfYzjTcX8" rel="noopener" target="_blank">Open the Google Form in a new tab ↗</a>
</section><aside class="brief"><h2>Apply with My SAYMHA</h2>
<p>Save your application and follow its progress through your account.</p>
@include('calls.links',['kind'=>'volunteer'])
</aside></div>
<h2>Before you apply</h2><p>Volunteers must be 18 or older. Complete your own answers without AI assistance. Selected applicants complete a free induction and any training and checks required for their role.</p>
<div class="actions"><a href="/volunteer/opportunities">Explore roles</a><a href="/volunteer/training">Volunteer training</a><a href="/programmes">Our programmes</a></div>
</main>
@endsection