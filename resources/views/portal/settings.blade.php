@extends('layouts.portal')@section('title','Account Settings')
@section('content')<h1>Account Settings</h1>
<form method="post" action="/my-saymha/settings/password" class="formcard">@csrf<h2>Change password</h2>
@foreach([['current_password','Current password'],['password','New password (at least 10 characters)'],['password_confirmation','Confirm new password']] as [$n,$l])<div class="field"><label for="{{ $n }}">{{ $l }}</label><input class="inp" id="{{ $n }}" name="{{ $n }}" type="password" required>@error($n)<p class="errmsg">{{ $message }}</p>@enderror</div>@endforeach
<div class="formacts"><button class="btn primary">Update Password</button></div></form>
<form method="post" action="/my-saymha/settings/sign-out-others" class="formcard" style="margin-top:20px">@csrf<h2>Where you are signed in</h2><p class="muted">This device is signed in. Confirm your password to sign out of every other device.</p>
<div class="field"><label for="cp2">Password</label><input class="inp" id="cp2" name="current_password" type="password" required></div><div class="formacts"><button class="btn line">Sign Out of Other Devices</button></div></form>
@endsection
