@extends('layouts.admin')@section('title',$course->title)
@section('content')<p class="small"><a href="/admin/learning">Learning</a></p><h1>{{ $course->title }}</h1>
<p class="muted lede">Lessons and quiz questions are written here by SAYMHA. A learner can start once at least one lesson is published. Until then, results for this course are recorded manually. Lessons use Markdown (headings with #, lists with -, links, bold and italic); raw HTML is removed.</p>
<h2 class="sec">Settings</h2>
<form method="post" action="/admin/courses/{{ $course->id }}/settings" class="toolbar">@csrf<label>Passing mark (%)<input class="inp" type="number" name="passing_mark" min="1" max="100" value="{{ $course->passing_mark }}"></label><label>Quiz attempts a day<input class="inp" type="number" name="max_attempts_per_day" min="1" max="20" value="{{ $course->max_attempts_per_day }}"></label><button class="btn primary small">Save settings</button></form>

<h2 class="sec">Lessons ({{ $lessons->count() }})</h2>
@foreach($lessons as $l)<details class="panel"><summary><b>{{ $l->position }}. {{ $l->title }}</b> <span class="pill {{ $l->is_published ? 'active' : 'pending' }}">{{ $l->is_published ? 'Published' : 'Draft' }}</span></summary>
<form method="post" action="/admin/courses/{{ $course->id }}/lessons/{{ $l->id }}" class="stack">@csrf @include('admin._lesson-fields',['l'=>$l])<div class="inline"><button class="btn primary small">Save lesson</button></div></form>
<form method="post" action="/admin/courses/{{ $course->id }}/lessons/{{ $l->id }}/delete" onsubmit="return confirm('Delete this lesson? Learner completion records for it are removed.')">@csrf<button class="btn danger small">Delete lesson</button></form></details>@endforeach
<details class="panel" @if($lessons->isEmpty()) open @endif><summary><b>Add a lesson</b></summary><form method="post" action="/admin/courses/{{ $course->id }}/lessons" class="stack">@csrf @include('admin._lesson-fields',['l'=>null,'next'=>($lessons->max('position') ?? 0)+1])<button class="btn primary small">Add lesson</button></form></details>

<h2 class="sec">Quiz questions ({{ $questions->count() }})</h2>
@foreach($questions as $q)<details class="panel"><summary><b>{{ $q->position }}. {{ \Illuminate\Support\Str::limit($q->prompt,90) }}</b> <span class="pill {{ $q->is_published ? 'active' : 'pending' }}">{{ $q->is_published ? 'Published' : 'Draft' }}</span></summary>
<form method="post" action="/admin/courses/{{ $course->id }}/questions/{{ $q->id }}" class="stack">@csrf @include('admin._question-fields',['q'=>$q])<button class="btn primary small">Save question</button></form>
<form method="post" action="/admin/courses/{{ $course->id }}/questions/{{ $q->id }}/delete" onsubmit="return confirm('Delete this question?')">@csrf<button class="btn danger small">Delete question</button></form></details>@endforeach
<details class="panel"><summary><b>Add a question</b></summary><form method="post" action="/admin/courses/{{ $course->id }}/questions" class="stack">@csrf @include('admin._question-fields',['q'=>null,'next'=>($questions->max('position') ?? 0)+1])<button class="btn primary small">Add question</button></form></details>
@endsection
