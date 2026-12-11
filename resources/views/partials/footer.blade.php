@php use App\Support\Org; @endphp
<footer class="ftr on-dark"><div class="wrap">
 <div class="grid">
  <div><img src="/img/primary_reversed.svg" alt="SAYMHA"><p class="small" style="margin-top:14px;max-width:34ch">{{ config('organisation.legal_name') }}</p>
   <p class="small fl">
    @foreach(['legal_form','registration_number','npo_number','pbo_number'] as $k)@if($v = Org::value($k)){{ config("organisation.labels.$k.0") }}: {{ $v }}<br>@endif @endforeach
   </p></div>
  <div><h4>Organisation</h4><ul><li><a href="/about">About SAYMHA</a></li><li><a href="/leadership">Leadership and governance</a></li><li><a href="/documents">Policies and documents</a></li><li><a href="/contact">Contact</a></li></ul></div>
  <div><h4>Take part</h4><ul><li><a href="/membership">Membership</a></li><li><a href="/volunteering">Volunteering</a></li><li><a href="/chapters">Chapters</a></li><li><a href="/partnerships">Partner with SAYMHA</a></li><li><a href="/get-help">Get help</a></li></ul></div>
  <div><h4>Contact</h4><ul class="fl">
   @foreach(['physical_address','email','phone'] as $k)@if($v = Org::value($k))<li>{{ $v }}</li>@endif @endforeach
   <li>{{ config('organisation.website') }}</li></ul></div>
 </div>
 <div class="fine"><span><a href="/privacy">Privacy Notice</a> · <a href="/terms">Terms of Use</a> · <a href="/accessibility">Accessibility Statement</a> · <a href="/safeguarding">Safeguarding</a> · <a href="/complaints">Complaints Procedure</a></span><span>&copy; {{ date('Y') }} {{ config('organisation.legal_name') }}. All rights reserved.</span></div>
</div></footer>
