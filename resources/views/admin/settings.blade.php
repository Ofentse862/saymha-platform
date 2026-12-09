@extends('layouts.admin')@section('title','Settings')
@section('content')<h1>Settings</h1>
<form method="post" action="/admin/settings" class="formcard">@csrf<h2>Sponsor a Child contribution amounts</h2><p class="muted">Whole rand amounts separated by commas. Visitors can always enter another amount.</p>
<div class="field"><label for="amounts">Amounts (rand)</label><input class="inp" id="amounts" name="amounts" value="{{ implode(', ', array_map(fn($c)=>intdiv($c,100), $amounts)) }}"></div><div class="formacts"><button class="btn primary">Save</button></div></form>
@endsection
