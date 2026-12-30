<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/users');
Route::post('/secret/refresh', [UserController::class, 'refreshSecret'])->name('secret.refresh');
Route::resource('users', UserController::class)->except('show');
