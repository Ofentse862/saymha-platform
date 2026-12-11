@extends('layouts.admin')@section('title','Settings')
@section('content')<h1>Settings</h1>
<form method="post" action="/admin/settings" class="formcard">@csrf<h2>Sponsor a Child contribution amounts</h2><p class="muted">Whole rand amounts separated by commas. Visitors can always enter another amount.</p>
<div class="field"><label for="amounts">Amounts (rand)</label><input class="inp" id="amounts" name="amounts" value="{{ implode(', ', array_map(fn($c)=>intdiv($c,100), $amounts)) }}"></div><div class="formacts"><button class="btn primary">Save</button></div></form>
<form method="post" action="/admin/settings/membership-fee" class="formcard" style="margin-top:20px">@csrf<h2>Annual membership fee</h2><p class="muted">Whole rand per member per year. A change applies to invoices created afterwards; an invoice already issued keeps its amount.</p>
<div class="field"><label for="fee_rands">Fee (rand)</label><input class="inp" id="fee_rands" name="fee_rands" type="number" min="0" max="10000" value="{{ $fee }}" required>@error('fee_rands')<p class="errmsg">{{ $message }}</p>@enderror</div><div class="formacts"><button class="btn primary">Save</button></div></form>
@endsection
