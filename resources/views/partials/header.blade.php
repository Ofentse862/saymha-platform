@php
$menu = [
 ['id' => 'about', 'label' => 'About SAYMHA', 'items' => [
  ['/about', 'Who we are', 'The organisation, its vision and mission'],
  ['/about#mandate', 'Mandate and approach', 'What SAYMHA does and how it works'],
  ['/about#values', 'Principles and values', 'What guides our work and decisions'],
  ['/about#documents', 'Policies and documents', 'The institutional documents SAYMHA works under'],
 ]],
 ['id' => 'work', 'label' => 'Our Work', 'items' => [
  ['/pillar', 'Five strategic pillars', 'The five areas of work and how they connect'],
  ['/programmes', 'Programmes', 'Programmes across schools, universities and communities'],
  ['/chapters', 'Chapters', 'Provincial chapters in schools and communities'],
 ]],
 ['id' => 'learn', 'label' => 'Learning & Research', 'items' => [
  ['/learning', 'The SAYMHA Centre', 'Learning and Development, Research and Scholarship'],
  ['/courses', 'Certificate Courses', 'Professional courses leading to a SAYMHA certificate'],
  ['/oli', 'Open Learning', 'Mind and Wellbeing, and Neurodiversity and Inclusion'],
  ['/research', 'Research and Scholarship', 'Library, publications, opportunities and the research network'],
  ['/editorial', 'Editorial Office', 'Calls for contributions and submissions'],
 ]],
 ['id' => 'involved', 'label' => 'Participation', 'items' => [
  ['/volunteer', 'Volunteer', 'Contribute skills and time to the work'],
  ['/participation', 'All ways to take part', 'Volunteering, membership, youth participation and partnership'],
  ['/membership', 'Membership', 'Formal annual affiliation with the Association'],
  ['/youth-participation', 'Youth participation', 'How young people help shape the work'],
  ['/opportunities', 'Opportunities Hub', 'Search every open call, with deadlines and eligibility'],
  ['/fellowships', 'Fellowships and cohorts', 'Structured programmes with a selected group'],
  ['/partnerships', 'Partnerships', 'Work with SAYMHA as an institution'],
  ['/sponsor', 'Sponsor a child', 'Support learners through SAYMHA programmes'],
 ]],
];
@endphp
<a class="sr" href="#main" data-skip>Skip to main content</a>
<header class="hdr"><div class="wrap">
 <a href="/"><img class="logo" src="/img/horizontal.svg" alt="South African Youth Mental Health Association, home"></a>
 <button class="btn line small menu-btn" aria-expanded="false" aria-controls="nav">Menu</button>
 <nav class="nav" id="nav" aria-label="Main" data-nav>
@foreach($menu as $m)
  <div class="dd"><button type="button" class="top" aria-expanded="false" aria-controls="mn-{{ $m['id'] }}">{{ $m['label'] }}<span class="car" aria-hidden="true"></span></button><div class="panel" id="mn-{{ $m['id'] }}" role="group" aria-label="{{ $m['label'] }}">@foreach($m['items'] as $i)<a href="{{ $i[0] }}"@if(request()->path() === ltrim(explode('#', $i[0])[0], '/') && ! str_contains($i[0], '#')) aria-current="page"@endif><b>{{ $i[1] }}</b><span>{{ $i[2] }}</span></a>@endforeach</div></div>
@endforeach
 </nav>
 <a class="btn line small" href="/login">Log in</a>
 <a class="btn primary small" href="/register">Sign up</a>
</div></header>
