@extends('layouts.site')@section('title','Sponsor a Child')
@section('content')

<main id="main">
<section class="spon-hero"><div class="wrap"><div class="spon-text"><span class="label light">Sponsor a Child</span><h1>Every child deserves access to opportunities that support their learning, development and wellbeing.</h1><p class="lead">Through SAYMHA’s programmes, we support learners with mental health education, learning opportunities and youth development initiatives.</p><a class="btn accent" href="#give">Sponsor a child</a></div><figure class="ph hero-ph" style="aspect-ratio:4/5"><img src="/photos/sponsor.jpg" alt="Smiling learners in school uniform" loading="lazy" onerror="this.closest('figure').remove()"></figure></div></section>
<section class="s"><div class="wrap"><div class="ed2"><figure class="ph " style="aspect-ratio:4/3"><img src="/photos/prog-schools.jpg" alt="Learners in a classroom" loading="lazy" onerror="this.closest('figure').remove()"></figure><div><h2>Extending the reach of the programmes</h2><p class="mid" style="margin-top:14px">Your contribution supports SAYMHA’s programmes: mental health education in schools, learning opportunities, and youth development that builds confidence and gives young people a voice.</p><p class="mid">Every contribution, large or small, helps a learner somewhere in South Africa.</p></div></div></div></section>
<section class="s tint" id="give"><div class="wrap"><div class="give"><h2>Choose your contribution</h2><p class="muted">Select a contribution amount, or state an amount of your own.</p>@php($amts = \App\Models\Setting::get('sponsor.amounts', [5000,10000,25000,50000,100000]))
@if(session('status'))<p class="okmsg" role="status">{{ session('status') }}</p>@endif
<form method="post" action="/sponsor-a-child">@csrf
<div class="amts">@foreach($amts as $i=>$c)<label class="amt"><input type="radio" name="amount" value="{{ $c }}" @checked(old('amount',25000)==$c) style="position:absolute;opacity:0"><b>R{{ number_format($c/100,0,'.',',') }}</b></label>@endforeach<label class="amt other"><b>Other</b><span>amount</span><input type="number" name="other_rands" min="20" max="100000" placeholder="Rand" style="width:100%;margin-top:6px" aria-label="Other amount in rand"></label></div>
<div class="field" style="margin-top:20px"><label for="payer_name">Your name</label><input class="inp" id="payer_name" name="payer_name" value="{{ old('payer_name') }}" required></div>
<div class="field"><label for="payer_email">Email address (for your receipt)</label><input class="inp" id="payer_email" name="payer_email" type="email" value="{{ old('payer_email') }}" required></div>
@if($errors->any())<ul role="alert">@foreach($errors->all() as $e)<li class="errmsg">{{ $e }}</li>@endforeach</ul>@endif
<p style="margin-top:28px"><button class="btn primary big">Proceed to secure payment</button></p></form></div></div></section></main>

@endsection
