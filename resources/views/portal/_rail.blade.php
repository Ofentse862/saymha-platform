@php($p = (int) $e->progress)
<aside class="rail" aria-label="Course progress">
  <div class="rail-top">
    <div class="ring{{ $p >= 100 ? ' done' : '' }}" role="img" aria-label="{{ $p }} per cent complete"><svg viewBox="0 0 100 100" aria-hidden="true"><circle class="bg" cx="50" cy="50" r="40"/><circle class="fg" cx="50" cy="50" r="40" stroke-dasharray="251.33" stroke-dashoffset="{{ round(251.33 * (1 - $p / 100), 2) }}"/></svg><span>{{ $p }}%</span></div>
    <div><a class="rail-title" href="/my-saymha/learning/{{ $course->slug }}">{{ $course->title }}</a><span class="small muted">{{ count($doneIds) }} of {{ $lessons->count() }} lessons complete</span></div>
  </div>
  <ol class="rail-list">
    @foreach($lessons as $l)
      @php($isDone = in_array($l->id, $doneIds, true))
      @php($open = $isDone || ($next && $next->id === $l->id) || $e->status === 'completed')
      <li class="{{ $isDone ? 'done' : ($open ? 'now' : 'locked') }}{{ isset($lesson) && $lesson->id === $l->id ? ' here' : '' }}">
        @if($open)<a href="/my-saymha/learning/{{ $course->slug }}/lessons/{{ $l->id }}"@if(isset($lesson) && $lesson->id === $l->id) aria-current="step"@endif>@else<span>@endif
        <i aria-hidden="true">{{ $isDone ? '✓' : $loop->iteration }}</i><b>{{ $l->title }}</b>@if($open)</a>@else<span class="vh">(locked)</span></span>@endif
      </li>
    @endforeach
    @if($lessons->isNotEmpty())
      <li class="quiz {{ $e->status === 'completed' ? 'done' : ($quizReady ?? false ? 'now' : 'locked') }}">
        @if(($quizReady ?? false) || $e->status === 'completed')<a href="/my-saymha/learning/{{ $course->slug }}/quiz">@else<span>@endif
        <i aria-hidden="true">{{ $e->status === 'completed' ? '✓' : '?' }}</i><b>Quiz<small>{{ $e->status === 'completed' ? 'Passed' : 'Opens after the last lesson' }}</small></b>@if(($quizReady ?? false) || $e->status === 'completed')</a>@else</span>@endif
      </li>
    @endif
  </ol>
</aside>
