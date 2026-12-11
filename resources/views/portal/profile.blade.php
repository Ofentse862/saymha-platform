@extends('layouts.portal')@section('title','My Profile')
@section('content')<h1>My Profile</h1>
<form method="post" action="/my-saymha/profile" class="formcard">@csrf
<div class="field"><label for="first_name">First name</label><input class="inp" id="first_name" name="first_name" value="{{ old('first_name',auth()->user()->first_name) }}" required @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror autocomplete="given-name">@error('first_name')<p class="errmsg" id="first_name-error" role="alert">{{ $message }}</p>@enderror</div>
<div class="field"><label for="surname">Surname</label><input class="inp" id="surname" name="surname" value="{{ old('surname',auth()->user()->surname) }}" required @error('surname') aria-invalid="true" aria-describedby="surname-error" @enderror autocomplete="family-name">@error('surname')<p class="errmsg" id="surname-error" role="alert">{{ $message }}</p>@enderror</div>
<div class="field"><label>Email address</label><p>{{ auth()->user()->email }}</p></div>
<div class="field"><label for="mobile">Mobile number <span class="opt">(optional)</span></label><input class="inp" id="mobile" name="mobile" value="{{ old('mobile',auth()->user()->mobile) }}" autocomplete="tel"></div>
<div class="formacts"><button class="btn primary">Save Profile</button></div></form>
@endsection
