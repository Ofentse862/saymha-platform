@extends('layouts.site')@section('title','Youth mental health education, research and practice')
@section('content')

<main id="main">
<section class="hero2"><div class="wrap">
 <div class="hero-text">
  <h1>Advancing Youth Mental Health Through Education, Research and Inclusive Practice.</h1>
  <p class="lead">SAYMHA is a youth-focused organisation advancing mental health education, research, advocacy, institutional engagement and youth development across South Africa’s schools, universities and communities.</p>
  <div class="actions"><a class="btn primary" href="/volunteer">Volunteer with SAYMHA</a><a class="btn line" href="/pillar">Explore our work</a></div>
 </div>
 <figure class="ph hero-ph" style="aspect-ratio:5/4"><img src="/photos/hero.jpg" alt="Young South Africans learning together in a classroom" fetchpriority="high"></figure>
</div></section>
@include('partials.proof')

<section class="quick"><div class="wrap">
 <a href="/programmes"><b>Programmes</b><span>Purposeful initiatives across schools, universities and communities</span></a>
 <a href="/courses"><b>Certificate Courses</b><span>Professional learning that builds practice and recognised credentials</span></a>
 <a href="/research"><b>Research</b><span>The library, submissions and collaboration with researchers</span></a>
 <a href="/partnerships"><b>Partnerships</b><span>Collaboration with institutions that share our commitment</span></a>
</div></section>




@php
$featured = \App\Support\Hub::search('', '', 'Open')->take(8);
@endphp
<section class="s" id="opportunities"><div class="wrap">
 <div class="sechead one"><h2>Open opportunities</h2><p>Calls to volunteer, apply, write and collaborate, each with its eligibility and deadline.</p></div>
 @if($featured->isNotEmpty())
 <div class="x-rail" data-rail aria-roledescription="carousel" aria-label="Open opportunities"><div class="x-rail-track" tabindex="0" role="list">@foreach($featured as $o)@php($d = $o->data)<a class="card x-slide" role="listitem" href="{{ \App\Support\Hub::url($o) }}"><div class="cb"><div class="x-meta"><span class="tag">{{ $d['category'] ?? '' }}</span>@if(\App\Support\Hub::illustrative($o))<span class="x-illus">Illustrative record</span>@endif</div><h3>{{ $o->title }}</h3><p>{{ $d['summary'] ?? '' }}</p><dl class="x-mini">@if(! empty($d['deadline']))<div><dt>Deadline</dt><dd>{{ \Carbon\Carbon::parse($d['deadline'])->format('j F Y') }}</dd></div>@endif @if(! empty($d['eligibility_summary']))<div><dt>Who can apply</dt><dd>{{ $d['eligibility_summary'] }}</dd></div>@endif</dl><span class="more">View details and apply</span></div></a>@endforeach</div></div>
 @else
 <div class="x-rv-group x-types">@foreach([['Volunteer','Contribute skills and time to programmes, research and chapters.','/volunteer'],['Become a member','A formal annual affiliation with the Association.','/membership'],['Contribute to research','Submit research or assist with a study.','/research'],['Write and publish','Submit to the Editorial Office.','/editorial']] as $t)<a class="x-type" href="{{ $t[2] }}" style="text-decoration:none;color:inherit"><h3>{{ $t[0] }}</h3><p>{{ $t[1] }}</p></a>@endforeach</div>
 @endif
 <p style="margin-top:28px"><a class="btn primary" href="/opportunities">Open the Opportunities Hub</a> <a class="btn line" href="/fellowships">Fellowships and cohorts</a></p>
</div></section>

<section class="s tint"><div class="wrap">
 <div class="sechead"><h2>Our work: five strategic pillars</h2><p>SAYMHA’s work is organised around five interdependent pillars, in which research informs practice, practice strengthens institutions and young leaders sustain the progress achieved.</p></div>
 @include('partials.pillars')
</div></section>

<section class="vmx"><div class="wrap"><div class="vm-card" data-vm>
 <div class="vm-tabs" role="tablist" aria-label="Vision and mission">
  <button role="tab" aria-selected="true" aria-controls="vm-vision" id="t-vision" class="on"><span>01</span>Our vision</button>
  <button role="tab" aria-selected="false" aria-controls="vm-mission" id="t-mission"><span>02</span>Our mission</button>
  <i class="vm-bar" aria-hidden="true"></i>
 </div>
 <div class="vm-panels">
  <div class="vm-panel on" role="tabpanel" id="vm-vision" aria-labelledby="t-vision"><p>A South Africa in which the mental health, dignity, developmental needs and neurodivergent experiences of young people are recognised, supported and meaningfully integrated into the country’s educational, social and institutional systems.</p></div>
  <div class="vm-panel" role="tabpanel" id="vm-mission" aria-labelledby="t-mission"><p>To advance youth mental health and neurodivergence inclusion through education, research, institutional engagement, policy advocacy and youth development, while working towards the transformation of systems that influence how young people learn, participate and develop.</p></div>
 </div>
 <a class="more light" href="/about#vision">Read more about SAYMHA</a>
</div></div></section>



<section class="s"><div class="wrap">
 <div class="sechead one"><h2>Featured programmes</h2></div>
 <div class="carousel" data-carousel role="region" aria-roledescription="carousel" aria-label="Featured programmes"><ul class="cr-track" tabindex="0"><li class="slide" role="group" aria-roledescription="slide" aria-label="1 of 8"><a class="card" href="/prog-1"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-schools.jpg" alt="National School Mental Health Education Programme" loading="lazy"></figure><div class="cb"><span class="tag">Schools</span><h3>National School Mental Health Education Programme</h3><p>A structured programme for implementation in South African high schools, with provincial coordination and institutional partnerships.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="2 of 8"><a class="card" href="/prog-2"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-advocates.jpg" alt="School Mental Health Advocates" loading="lazy"></figure><div class="cb"><span class="tag">Schools</span><h3>School Mental Health Advocates</h3><p>A learner advocacy initiative in schools where suitable partnerships exist, with adult oversight.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="3 of 8"><a class="card" href="/prog-3"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-neuro.jpg" alt="Neurodivergence awareness and educator development" loading="lazy"></figure><div class="cb"><span class="tag">Educators</span><h3>Neurodivergence awareness and educator development</h3><p>Awareness education on ADHD, autism, dyslexia and related differences for learners, educators, school management and parents.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="4 of 8"><a class="card" href="/prog-4"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-council.jpg" alt="Neurodivergence and Inclusive Education Advisory Council" loading="lazy"></figure><div class="cb"><span class="tag">Advisory</span><h3>Neurodivergence and Inclusive Education Advisory Council</h3><p>An advisory body that brings lived experience and professional expertise to SAYMHA’s work on inclusion.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="5 of 8"><a class="card" href="/prog-5"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-summit.jpg" alt="National Learner Mental Health Summit" loading="lazy"></figure><div class="cb"><span class="tag">Learners</span><h3>National Learner Mental Health Summit</h3><p>A national convening of learners, educators and partners, giving young people a platform to articulate what they expect of their schools.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="6 of 8"><a class="card" href="/prog-6"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-research.jpg" alt="Collaborative research projects" loading="lazy"></figure><div class="cb"><span class="tag">Researchers</span><h3>Collaborative research projects</h3><p>Research projects developed with universities, researchers and young people on youth mental health, neurodivergence and educational environments.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="7 of 8"><a class="card" href="/prog-7"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-recognition.jpg" alt="Recognition initiatives" loading="lazy"></figure><div class="cb"><span class="tag">Young people</span><h3>Recognition initiatives</h3><p>Recognition of young people and institutions that make a distinguished contribution to youth mental health and inclusion.</p><span class="more">Read more</span></div></a></li><li class="slide" role="group" aria-roledescription="slide" aria-label="8 of 8"><a class="card" href="/prog-8"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/prog-community.jpg" alt="Community and municipal engagement" loading="lazy"></figure><div class="cb"><span class="tag">Communities</span><h3>Community and municipal engagement</h3><p>Collaboration with municipalities, community organisations and local services to ensure that support for young people is coordinated across school and community.</p><span class="more">Read more</span></div></a></li></ul>
 <div class="cctl"><button type="button" class="btn line small" data-prev aria-label="Previous programmes">Previous</button><button type="button" class="btn line small" data-pause aria-pressed="false">Pause</button><button type="button" class="btn line small" data-next aria-label="Next programmes">Next</button></div></div>
 <p style="margin-top:32px"><a class="btn line" href="/programmes">See all programmes</a></p>
</div></section>

<section class="s partfeature"><div class="wrap"><div class="cta"><div><h2>Contribute to the work</h2><p>SAYMHA welcomes individuals who wish to contribute their knowledge, skills and time to its programmes and organisational work.</p></div><div class="acts"><a class="btn line" href="/volunteer/opportunities">Explore volunteering areas</a></div></div></div></section>

<section class="s centre on-dark"><div class="wrap"><div class="ed2">
 <figure class="ph " style="aspect-ratio:4/3"><img src="/photos/centre.jpg" alt="Learners and an educator working together at a table" loading="lazy"></figure>
 <div><span class="label light">SAYMHA Centre for Learning and Research</span><h2>Advancing knowledge through education, research and scholarship.</h2><p>The Centre is the learning and scholarship division of SAYMHA, comprising two specialist departments.</p>
  <div class="dept"><h3><a href="/learning">Department of Learning and Development</a></h3><p>Certificate courses, the Open Learning Initiative, the Volunteer Learning Pathway, and institutional training and professional development programmes.</p></div>
  <div class="dept"><h3><a href="/research">Department of Research and Scholarship</a></h3><p>The Research Library, research submissions, the Research Showcase, working papers and briefs, together with research opportunities, events and a collaborative network.</p></div>
  <p style="margin-top:26px"><a class="btn accent" href="/learning">Visit the Centre</a></p></div>
</div></div></section>

<section class="s"><div class="wrap">
 <div class="sechead"><h2>Learn with SAYMHA</h2><p>Rigorous, accessible learning that equips educators, practitioners, volunteers and researchers to advance youth wellbeing.</p></div>
 <div class="cards3">
  <a class="card" href="/courses"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/courses.jpg" alt="Students studying together" loading="lazy"></figure><div class="cb"><span class="tag">Certificate Courses</span><h3>Professional development that builds expertise and credibility</h3><p>A portfolio of certificate courses spanning safeguarding, inclusive practice, programme leadership and research methods.</p><span class="more">Explore courses</span></div></a>
  <a class="card" href="/oli"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/oli-mind.jpg" alt="A young person reading outdoors" loading="lazy"></figure><div class="cb"><span class="tag">Open Learning Initiative</span><h3>Knowledge freely available to every community</h3><p>Curated collections on mental wellbeing and neurodiversity, offered at no cost to learners, families and educators.</p><span class="more">Discover the collections</span></div></a>
  <a class="card" href="/research"><figure class="ph " style="aspect-ratio:3/2"><img src="/photos/research.jpg" alt="Researchers reviewing work together" loading="lazy"></figure><div class="cb"><span class="tag">Research and Scholarship</span><h3>Scholarship that informs practice and policy</h3><p>A platform for emerging and established researchers to publish, collaborate and shape the evidence base.</p><span class="more">Explore research</span></div></a>
 </div>
</div></section>



<section class="s tint"><div class="wrap"><div class="ed"><div><h2>Institutional partnerships</h2><p class="mid" style="margin-top:14px">SAYMHA works with schools, universities, provincial chapters, government and civil society organisations. Institutions may collaborate with SAYMHA without becoming members.</p><p><a class="btn line" href="/partnerships">Partnerships</a> <a class="btn line" href="/chapters">Chapters</a></p></div></div></div></section>

<section class="s sponsorband"><div class="wrap"><div class="ed2">
 <div><span class="label">Sponsor a Child</span><h2>Every child deserves access to opportunities that support their learning and wellbeing.</h2><p>Your contribution enables SAYMHA to extend mental health education, learning opportunities and youth development to a greater number of learners.</p><p style="margin-top:22px"><a class="btn primary" href="/sponsor">Sponsor a child</a></p></div>
 <figure class="ph " style="aspect-ratio:4/3"><img src="/photos/sponsor.jpg" alt="Smiling learners in school uniform" loading="lazy"></figure>
</div></div></section>
<section class="s mem-home"><div class="wrap"><div class="ed"><div><h2>Membership</h2><p class="mid" style="margin-top:14px">Membership is a formal annual affiliation with the Association, separate from volunteering. It is open to individuals who support SAYMHA’s objects.</p><p><a class="btn line" href="/membership">About membership</a></p></div></div></div></section>
</main>

@endsection
