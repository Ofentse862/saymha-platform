@extends('layouts.site')@section('title','About SAYMHA')
@section('content')

<main id="main">
<div class="phead"><div class="wrap"><div class="phead-text"><div class="crumb"><a href="/">Home</a> / About SAYMHA</div><h1>About SAYMHA</h1><p class="lead">A youth-focused organisation working across mental health education, research, advocacy, institutional engagement and youth development.</p></div><figure class="ph " style="aspect-ratio:4/3"><img src="/photos/about.jpg" alt="Young people and an educator in conversation" loading="lazy" onerror="this.remove()"></figure></div></div>
<section class="s"><div class="wrap"><div class="side-layout">
 <nav aria-label="About pages" class="subnav"><ul><li><a href="#who">Who we are</a></li><li><a href="#vision">Vision and mission</a></li><li><a href="#mandate">Organisational mandate</a></li><li><a href="#values">Principles and values</a></li><li><a href="#approach">Our approach</a></li><li><a href="#membership">Membership</a></li><li><a href="#documents">Policies and documents</a></li></ul></nav>
 <div class="prose">
  <h2 id="who">Who we are</h2>
  <p>The South African Youth Mental Health Association, known as SAYMHA, is a youth-led organisation. It exists to advance youth mental health, and the recognition of neurodivergent learners, through education, research, institutional engagement, policy advocacy and youth development.</p>
  <p>SAYMHA’s work proceeds from a clear premise: the mental health and development of a young person cannot be separated from the home, the school, the community and the institutions in which that young person grows.</p>
  <h2 id="vision" style="margin-top:56px">Vision and mission</h2>
  <div class="vm2"><div><span class="label">Vision</span><p>A South Africa in which the mental health, dignity, developmental needs and neurodivergent experiences of young people are recognised, supported and meaningfully integrated into the country’s educational, social and institutional systems.</p></div><div><span class="label">Mission</span><p>To advance youth mental health and neurodivergence inclusion through education, research, institutional engagement, policy advocacy and youth development, while working towards the transformation of systems that influence how young people learn, participate and develop.</p></div></div>
  <h2 id="mandate" style="margin-top:56px">Organisational mandate</h2>
  <p>SAYMHA’s mandate is organised around five strategic pillars: research and scholarship; national youth mental health education and advocacy; policy engagement and institutional advocacy; neurodivergence and inclusive educational development; and youth leadership, opportunities and recognition.</p>
  <div class="pillars compact"><a class="prow" href="/pillar-1"><span class="num">01</span><div><h3>Research and scholarship</h3></div><span class="more">Read more</span></a><a class="prow" href="/pillar-2"><span class="num">02</span><div><h3>Education and advocacy</h3></div><span class="more">Read more</span></a><a class="prow" href="/pillar-3"><span class="num">03</span><div><h3>Policy and institutions</h3></div><span class="more">Read more</span></a><a class="prow" href="/pillar-4"><span class="num">04</span><div><h3>Neurodivergence and inclusion</h3></div><span class="more">Read more</span></a><a class="prow" href="/pillar-5"><span class="num">05</span><div><h3>Youth leadership</h3></div><span class="more">Read more</span></a></div>
  <h2 id="values" style="margin-top:56px">Principles and values</h2>
  <div class="vgrid"><div class="vcell"><h3>Dignity</h3><p>Every young person is afforded respect, irrespective of circumstance, identity or manner of learning.</p></div><div class="vcell"><h3>Evidence</h3><p>Decisions and advocacy are grounded in research, documented experience and genuine consultation.</p></div><div class="vcell"><h3>Inclusion</h3><p>Difference is anticipated and supported, within schools and the organisations that serve young people.</p></div><div class="vcell"><h3>Participation</h3><p>Young people contribute to the design, delivery and evaluation of the work that affects them.</p></div><div class="vcell"><h3>Safety</h3><p>Safeguarding, confidentiality and ethical practice take precedence over every programme and publication.</p></div><div class="vcell"><h3>Collaboration</h3><p>SAYMHA works in partnership with schools, institutions and communities.</p></div></div>
  <h2 id="approach" style="margin-top:56px">Our approach</h2>
  <div class="steps4"><div class="step"><span class="n">1</span><h3>Start with institutions</h3><p>Young people develop within schools, families and communities. SAYMHA engages these institutions in order to strengthen the environments in which young people learn and grow.</p></div><div class="step"><span class="n">2</span><h3>Build the evidence</h3><p>Research and documented practice inform every programme and every position that SAYMHA adopts.</p></div><div class="step"><span class="n">3</span><h3>Teach what is learned</h3><p>Findings are returned to educators, learners and communities through courses, open learning and workshops.</p></div><div class="step"><span class="n">4</span><h3>Develop young leaders</h3><p>Young people participate at every level, as learners, researchers, advocates and leaders.</p></div></div>
  <h2 id="membership" style="margin-top:56px">Membership</h2>
  <p>SAYMHA is a membership association. Members support its objects, take part in its programmes and learning, and vote at general meetings. Membership is annual, the fee is R{{ \App\Support\Membership::feeRands() }} for every category, and it is renewed by payment.</p>
  <p><a class="btn line" href="/membership">About membership</a></p>
  <h2 id="documents" style="margin-top:56px">Policies and institutional documents</h2>
  <p>SAYMHA is governed by published policies on safeguarding, privacy, ethics and conduct.</p>
  <p><a class="btn line" href="/policies">Our policies</a></p>
   </div>
</div></div></section></main>

@endsection
