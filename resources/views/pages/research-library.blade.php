@extends('layouts.site')@section('title','Research Library')
@section('content')

<main id="main">
<div class="pagehead"><div class="wrap"><div class="crumb"><a href="/">Home</a> / <a href="/learning">Learning and Research</a> / <a href="/research">Research and Scholarship</a> / Research Library</div><h1>Research Library</h1><p class="lead">A developing collection of research and policy documents on youth mental health, neurodivergence and education.</p></div></div>
<section class="s" style="padding-top:36px"><div class="wrap">
 <form class="bigsearch" aria-label="Search the library"><div class="inp">Search by title, author or topic</div><a class="btn primary" href="#">Search</a></form>
 <h2 style="margin:44px 0 18px">Browse by type</h2><p class="small muted" style="margin:-6px 0 18px">Publicly available items open directly. Where access to an item is limited, the entry says so.</p><div class="tgrid"><div class="tcell"><h3>Research articles</h3><p>Peer-reviewed and scholarly work</p></div><div class="tcell"><h3>Reports</h3><p>Evaluations and institutional reports</p></div><div class="tcell"><h3>Working papers</h3><p>SAYMHA Working Paper Series</p></div><div class="tcell"><h3>Policy briefs</h3><p>Plain-language summaries for decision-makers</p></div><div class="tcell"><h3>Educational resources</h3><p>Teaching and learning materials</p></div></div>
 <div class="lib-empty"><div><h2>The library is opening</h2><p>SAYMHA’s inaugural working papers and briefs are in preparation, and the library will present external research and policy documents alongside them. Each entry records its authors, date of publication and licence, and files are hosted only where licensing permits.</p><p style="margin-top:18px"><a class="btn primary" href="/login?next=/research/submit">Submit Research</a> <a class="btn line" href="/research">About Research and Scholarship</a></p></div><figure class="ph " style="aspect-ratio:4/3"><img src="/photos/research.jpg" alt="Researchers reviewing a paper together" loading="lazy" onerror="this.closest('figure').remove()"></figure></div>
</div></section></main>

@endsection
