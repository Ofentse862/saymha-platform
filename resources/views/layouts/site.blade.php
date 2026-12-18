<!doctype html><html lang="en-ZA"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">@php $t = trim($__env->yieldContent('title')); $fullTitle = str_contains($t, 'SAYMHA') ? $t : $t.' | SAYMHA'; $pageUrl = url(request()->path()==='/' ? '/' : '/'.request()->path()); $ogImage = url(trim($__env->yieldContent('og_image')) ?: '/img/og.png'); @endphp@php
$org = ['@'.'type'=>'NGO','@'.'id'=>url('/').'#organization','name'=>'South African Youth Mental Health Association','alternateName'=>'SAYMHA','url'=>url('/'),'logo'=>url('/img/og.png'),'areaServed'=>['@'.'type'=>'Country','name'=>'South Africa'],'knowsAbout'=>['Youth mental health','Neurodivergence inclusion','Mental health education','Mental health research']];
$schema = [$org];
if (request()->path()==='/') { $schema[] = ['@'.'type'=>'WebSite','@'.'id'=>url('/').'#website','url'=>url('/'),'name'=>'SAYMHA','alternateName'=>'South African Youth Mental Health Association','inLanguage'=>'en-ZA','publisher'=>['@'.'id'=>url('/').'#organization']]; }
else {
    $crumbs = [['@'.'type'=>'ListItem','position'=>1,'name'=>'Home','item'=>url('/')]];
    $segments = array_values(array_filter(explode('/', request()->path())));
    $acc = '';
    foreach ($segments as $i => $seg) { $acc .= '/'.$seg; $last = $i === count($segments)-1; $crumbs[] = ['@'.'type'=>'ListItem','position'=>$i+2,'name'=>$last ? $t : ucwords(str_replace('-', ' ', $seg)),'item'=>url($acc)]; }
    $schema[] = ['@'.'type'=>'BreadcrumbList','itemListElement'=>$crumbs];
    $schema[] = ['@'.'type'=>'WebPage','@'.'id'=>$pageUrl.'#webpage','url'=>$pageUrl,'name'=>$fullTitle,'inLanguage'=>'en-ZA','isPartOf'=>['@'.'id'=>url('/').'#website'],'about'=>['@'.'id'=>url('/').'#organization']];
}
@endphp<title>{{ $fullTitle }}</title><meta name="description" content="@yield('description', 'The South African Youth Mental Health Association advances youth mental health and neurodivergence inclusion through education, research and advocacy.')"><meta name="theme-color" content="#0F3300"><link rel="icon" href="/favicon.ico"><link rel="canonical" href="{{ $pageUrl }}"><meta property="og:type" content="website"><meta property="og:site_name" content="SAYMHA"><meta property="og:title" content="{{ $fullTitle }}"><meta property="og:description" content="@yield('description', 'The South African Youth Mental Health Association advances youth mental health and neurodivergence inclusion through education, research and advocacy.')"><meta property="og:url" content="{{ $pageUrl }}"><meta property="og:image" content="{{ $ogImage }}"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="South African Youth Mental Health Association logo"><meta property="og:locale" content="en_ZA"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="{{ $fullTitle }}">@if(request()->is('search','verify/*','verify-member/*'))<meta name="robots" content="noindex">@endif<script type="application/ld+json">{!! json_encode(['@'.'context'=>'https://schema.org','@'.'graph'=>$schema], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) !!}</script><link rel="stylesheet" href="/css/saymha.css?v={{ substr(md5_file(public_path('css/saymha.css')), 0, 8) }}"></head><body>
@include('partials.header')
@yield('content')
@include('partials.footer')
@include('partials.scripts')
</body></html>
