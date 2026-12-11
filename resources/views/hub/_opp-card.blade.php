@php($d = $o->data)
<a class="card x-opp" href="{{ \App\Support\Hub::url($o) }}">
 <div class="cb">
  <div class="x-meta"><span class="tag">{{ $d['category'] ?? 'Opportunity' }}</span>@include('hub._status', ['o' => $o])</div>
  <h3>{{ $o->title }}</h3>
  <p>{{ $d['summary'] ?? '' }}</p>
  <dl class="x-mini">
   @if(! empty($d['eligibility_summary']))<div><dt>Who can apply</dt><dd>{{ $d['eligibility_summary'] }}</dd></div>@endif
   @if(! empty($d['deadline']))<div><dt>Deadline</dt><dd><time datetime="{{ $d['deadline'] }}">{{ \Carbon\Carbon::parse($d['deadline'])->format('j F Y') }}</time></dd></div>@endif
  </dl>
  <span class="more">{{ \App\Support\Hub::isOpen($o) ? 'View details and apply' : 'View details' }}</span>
 </div>
</a>
