<?php

use App\Http\Controllers\SmtpController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/users');
Route::get('/smtp', [SmtpController::class, 'index'])->name('smtp.index');
Route::post('/smtp', [SmtpController::class, 'test'])->name('smtp.test')->middleware('throttle:20,1');
Route::post('/secret/refresh', [UserController::class, 'refreshSecret'])->name('secret.refresh');
Route::resource('users', UserController::class)->except('show');
