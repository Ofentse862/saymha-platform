@php($closed=$kind!=='volunteer' && \App\Models\CallEntry::deadline($kind)->isPast())
@if($closed)
<p>Submissions have closed.</p>
@endif
<div class="actions">
@auth
<a class="btn primary" href="/apply/{{ $kind }}">{{ $closed?'View submission':'Continue in My SAYMHA' }}</a>
@else
<a class="btn primary" href="/login?next=/apply/{{ $kind }}">{{ $closed?'Sign in to view submission':'Sign in to apply' }}</a>
@unless($closed)<a href="/register?next=/apply/{{ $kind }}">Create a free account</a>@endunless
@endauth
</div>