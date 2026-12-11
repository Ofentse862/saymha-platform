@php $proof = \App\Support\Proof::data(); @endphp
@if($proof['any'])
<section class="proof" aria-label="SAYMHA in numbers and partners"><div class="wrap">
 @foreach($proof['stats'] as $s)<div class="stat"><b>{{ $s['n'] }}</b><span>{{ $s['label'] }}</span></div>@endforeach
 @if($proof['partners'])<div class="logos" role="list" aria-label="Partners">@foreach($proof['partners'] as $p)<div role="listitem">@if($p['logo'])<img src="{{ $p['logo'] }}" alt="{{ $p['name'] }}" height="44">@else<span>{{ $p['name'] }}</span>@endif</div>@endforeach</div>@endif
 @if($proof['quote'])<blockquote><p style="margin:0">“{{ $proof['quote']['text'] }}”</p><footer>{{ $proof['quote']['by'] }}</footer></blockquote>@endif
</div></section>
@endif
