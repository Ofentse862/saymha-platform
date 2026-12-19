@extends('layouts.portal')
@section('title',config("calls.$kind.title"))
@section('content')
@include('calls.style')
@php($closed=\App\Models\CallEntry::deadline($kind)->isPast())
@php($review=$step===count($steps))
@php($values=$entry->answers)
@php($essay=$kind==='essay')
<div class="call" style="max-width:780px;padding-top:12px">
<a href="/opportunities/{{ $kind }}">← {{ $essay?'Essay question and rules':'Fellowship details' }}</a>
<h1 style="font-size:clamp(1.6rem,4vw,2.4rem);margin:18px 0">{{ config("calls.$kind.title") }}</h1>
@if($errors->any())
<div role="alert" class="errmsg"><strong>Check the following before continuing</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif
@if($entry->submitted_at)
<p class="eyeline">Reference · {{ $entry->reference }}</p>
@if($essay && $entry->payment?->status==='paid' && $entry->payment->paid_at?->gt(\App\Models\CallEntry::deadline('essay')))
<p>Payment arrived after closing. Your entry is on hold. <a href="/contact">Contact SAYMHA about a refund</a>.</p>
@elseif(!$essay || ($entry->payment?->status==='paid' && !$entry->payment->refunded_cents))
<h2>{{ $essay?'Payment verified · Entry received':'Application received' }}</h2>
<p>Submitted {{ $entry->submitted_at->timezone('Africa/Johannesburg')->format('j F Y, H:i') }} SAST. Keep this reference for enquiries. We will contact you at {{ $values['email'] }}.</p>
@if($essay)<a href="/my-saymha/payments/{{ $entry->payment_id }}/receipt">View payment receipt</a>
@else<p>Selection takes place in February 2027. To request an adjustment or withdraw, <a href="/contact">write to SAYMHA</a>.</p>@endif
@elseif($entry->payment?->refunded_cents || $entry->payment?->status==='refunded')
<p>Refund recorded. Contact SAYMHA about your entry status.</p>
@else
<h2>{{ $entry->payment?->status==='failed'?'Payment unsuccessful':'Payment required' }}</h2>
<p>Your file is locked. Your entry will only go to the judges once the R50 payment is verified. If you paid, check the status before trying again.</p>
<div class="actions">
@if(!$closed && \App\Models\CallEntry::payable())
<form method="post" action="/apply/essay/pay">@csrf<button class="btn primary">{{ $entry->checkout && $entry->payment->status==='pending'?'Resume checkout':'Pay R50 with Paystack' }}</button></form>
@else<p>New payments are closed.</p>@endif
<form method="post" action="/apply/essay/check">@csrf<button class="btn line">Check payment status</button></form>
</div><a href="/contact">Get help with this payment</a>
@endif
<a href="/opportunities">Explore other opportunities</a>
@elseif($closed)
<p>Applications have closed. There is no submitted entry for this account.</p>
@else
<p class="eyeline">Step {{ $step+1 }} of {{ count($steps)+1 }} · {{ array_keys($steps)[$step] ?? 'Review' }}</p>
<progress aria-label="Application progress" max="{{ count($steps)+1 }}" value="{{ $step+1 }}"></progress>
<p>Contact email · {{ auth()->user()->email }}<br>Closes {{ \App\Models\CallEntry::deadline($kind)->format('j F Y') }} at 23:59 SAST.</p>
@if(!$essay)
<div class="brief">@include('calls.docs')
<p>Complete your answers independently without AI. Use examples from any setting. Omit private health information and other people’s names from your answers. For adjustments, <a href="/contact" target="_blank">contact us</a>.</p></div>
@else
<p>Read the <a href="/opportunities/essay" target="_blank">question and rules</a> before entering. Leave your name out of the document.</p>
@endif
<form action="/apply/{{ $kind }}" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="step" value="{{ $step }}">
<input type="hidden" name="revision" value="{{ $entry->revision }}">
@if($review)
<h2>Check your details</h2>
@foreach($steps as $section=>$fields)
<div class="sectionlink"><h3>{{ $section }}</h3><a href="?step={{ $loop->index }}">Edit</a></div>
@foreach($fields as $key=>[$label,$type])
<strong>{{ $label }}</strong>
@if($key==='document')
<p><a href="/apply/{{ $kind }}/file">Download and check your uploaded file</a></p>
@else
<p class="answer">{{ $type==='check'?'Confirmed':$values[$key] }}</p>
@endif
@endforeach
@endforeach
@else
<h2>{{ array_keys($steps)[$step] }}</h2>
@foreach(array_values($steps)[$step] as $key=>[$label,$type])
@php($answer=old($key,$values[$key]??($key==='name'?auth()->user()->name:'')))
@if($type==='check')
<label class="question checkline"><input type="checkbox" name="{{ $key }}" value="1" required @checked(old('revision')!==null ? old($key) : $answer)><span>{{ $label }}</span></label>
@else
<div class="question"><label for="{{ $key }}">{{ $label }}</label>
@if(is_int($type))
<textarea id="{{ $key }}" class="inp" name="{{ $key }}" rows="6" required maxlength="6000" data-limit="{{ $type }}" aria-describedby="{{ $key }}-count">{{ $answer }}</textarea>
<small id="{{ $key }}-count">Maximum {{ $type }} words</small>
@elseif($key==='document')
@if($entry->document)<p>File saved. Choose another to replace it.</p>@endif
<input class="inp" type="file" accept=".{{ $type }}" id="document" name="document" @required(!$entry->document)>
@else
<input class="inp" type="{{ $type }}" id="{{ $key }}" name="{{ $key }}" required value="{{ $answer }}" maxlength="{{ $type==='email'?190:200 }}" @if($type==='number') min="1200" max="1800" @endif>
@endif
</div>
@endif
@error($key)<p class="errmsg">{{ $message }}</p>@enderror
@endforeach
@endif
<p>We use your details to assess and administer this {{ $essay?'competition':'Fellowship' }} and communicate outcomes. <a href="/privacy" target="_blank">Privacy Notice</a></p>
@if($review)
@if(!$essay || \App\Models\CallEntry::payable())
<label class="question checkline"><input required type="checkbox" name="confirm" value="1"><span>I have checked my answers and file. I understand that confirming locks my submission{{ $essay?' and payment is required for judging':'' }}.</span></label>
<button class="btn primary">{{ $essay?'Confirm file and continue to payment':'Submit Fellowship application' }}</button>
@else
<p role="status">Your draft is saved. Paid entries are not open yet.</p>
@endif
@else
<div class="actions">
<button class="btn primary" name="action" value="next">{{ $step+1===count($steps)?'Save and review':'Save and continue' }}</button>
<button class="btn line" name="action" value="draft" formnovalidate>Save draft</button>
@if($step)<a href="?step={{ $step-1 }}">Back without saving</a>@endif
</div>
@endif
</form>
@endif
</div>
<script src="/js/call-words.js" defer></script>
@endsection