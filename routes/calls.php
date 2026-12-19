<?php

use App\Http\Controllers\CallController;
use App\Http\Controllers\CallReviewController;
use Illuminate\Support\Facades\Route;

Route::view('/opportunities/fellowship','calls.fellowship');
Route::view('/opportunities/volunteer','calls.volunteer');
Route::view('/opportunities/essay','calls.essay');

Route::middleware(['auth','verified'])->group(function () {
    Route::get('/apply/{opportunity}',[CallController::class,'form'])->where('opportunity','essay|fellowship')->name('calls.form');
    Route::post('/apply/{opportunity}',[CallController::class,'save'])->where('opportunity','essay|fellowship')->middleware('throttle:40,10,call-save-');
    Route::get('/apply/{opportunity}/file',[CallController::class,'download'])->where('opportunity','essay|fellowship');
    Route::post('/apply/essay/pay',[CallController::class,'checkout'])->middleware('throttle:6,10,essay-init-');
    Route::post('/apply/essay/check',[CallController::class,'check'])->middleware('throttle:10,10,essay-check-');
});

Route::middleware(['auth','verified','admin.access','staff'])->prefix('admin/calls')->group(function () {
    Route::get('/{kind}',[CallReviewController::class,'index'])->where('kind','essay|fellowship');
    Route::get('/entry/{entry}',[CallReviewController::class,'show']);
    Route::get('/entry/{entry}/file',[CallReviewController::class,'file']);
    Route::post('/entry/{entry}',[CallReviewController::class,'score']);
});
