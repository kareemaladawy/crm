<?php

use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// SPA session auth (Sanctum cookie-based). The SPA must first GET /sanctum/csrf-cookie.
Route::post('/login', [SessionController::class, 'store'])->name('login');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth:web')->name('logout');
