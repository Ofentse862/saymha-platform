@php($val = old($name, $a->data[$name] ?? ($f['type']==='checkboxes'?[]:'')))
<div class="field">
@if($f['type']==='checkbox')
 <label class="chk"><input type="checkbox" name="{{ $name }}" value="1" @checked($val)><span>{{ $f['label'] }}@if(!empty($f['required'])) <b aria-hidden="true">*</b>@endif</span></label>
@else
 <label for="f-{{ $name }}">{{ $f['label'] }}@if(empty($f['required'])) <span class="opt">(optional)</span>@endif</label>
 @if($f['type']==='textarea')<textarea class="inp" id="f-{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="f-{{ $name }}-error"@enderror rows="6">{{ $val }}</textarea>
 @elseif($f['type']==='select')<select class="inp" id="f-{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="f-{{ $name }}-error"@enderror><option value="">Select</option>@foreach($f['options'] as $o)<option @selected($val===$o)>{{ $o }}</option>@endforeach</select>
 @elseif($f['type']==='checkboxes')@foreach($f['options'] as $o)<label class="chk"><input type="checkbox" name="{{ $name }}[]" value="{{ $o }}" @checked(in_array($o,(array)$val))><span>{{ $o }}</span></label>@endforeach
 @elseif($f['type']==='file')<input class="inp" id="f-{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="f-{{ $name }}-error"@enderror type="file" accept="application/pdf">@if(!empty($a->data[$name]))<p class="small">A document has been uploaded. Choose a new file to replace it.</p>@endif
 @else<input class="inp" id="f-{{ $name }}" name="{{ $name }}" @error($name) aria-invalid="true" aria-describedby="f-{{ $name }}-error"@enderror type="text" value="{{ $val }}">@endif
@endif
@error($name)<p class="errmsg" id="f-{{ $name }}-error" role="alert">{{ $message }}</p>@enderror
</div>
