@php use App\Support\Org; @endphp
<dl class="ident">
 <div><dt>Full legal name</dt><dd>{{ config('organisation.legal_name') }}</dd></div>
 @foreach(['legal_form','registration_number','registration_date','npo_number','pbo_number','tax_reference','registered_address','physical_address','postal_address','email','phone'] as $k)
  @if($v = Org::value($k))<div><dt>{{ config("organisation.labels.$k.0") }}</dt><dd>{{ $v }}</dd></div>@endif
 @endforeach
 <div><dt>Website</dt><dd>{{ config('organisation.website') }}</dd></div>
</dl>
