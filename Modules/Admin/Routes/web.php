<?php

/*
|--------------------------------------------------------------------------
| Admin Module - Authentication Routes Only
|--------------------------------------------------------------------------
|
| This file contains only the authentication routes for the admin guard.
| All other admin routes are defined in routes/web.php
|
*/

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\AuthController;

// Admin Authentication Routes (No middleware)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:admin')->name('logout');
});
