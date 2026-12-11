@php($c = \App\Models\Course::where('slug', $slug)->first())
@if($c && $c->lessons()->where('is_published', true)->exists())
<ol class="outline">@foreach($c->lessons()->where('is_published', true)->orderBy('position')->get() as $l)<li><span class="n">{{ $loop->iteration }}</span><div><h3>{{ $l->title }}</h3>@if($l->minutes)<p class="small muted" style="margin:2px 0 0">About {{ $l->minutes }} minutes</p>@endif</div></li>@endforeach
@php($qn = $c->questions()->where('is_published', true)->count())
@if($qn)<li><span class="n">&#10003;</span><div><h3>Assessment</h3><p class="small muted" style="margin:2px 0 0">{{ $qn }} questions. The pass mark is {{ $c->passing_mark }}%.</p></div></li>@endif</ol>
@endif
