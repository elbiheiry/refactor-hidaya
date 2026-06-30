<?php

use Illuminate\Support\Facades\Route;
use Modules\User\Http\Controllers\Admin\UserController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['web']], function () {
    // User web routes will be defined here
});

// Admin routes for User management
Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin', 'admin_tenant'])->group(function () {
    Route::get('user/update_status', [UserController::class, 'updateStatus'])->name('user.status');
    Route::get('user/{id}/callback-history', [UserController::class, 'callbackHistory'])->name('user.callback-history');
    Route::resource('user', UserController::class);
});
