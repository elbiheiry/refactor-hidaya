<?php

/*
|--------------------------------------------------------------------------
| Admin Module - Routes
|--------------------------------------------------------------------------
|
| This file contains routes for the admin module including authentication
| and admin management routes.
|
*/

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\AuthController;
use Modules\Admin\Http\Controllers\AdminController;
use Modules\Admin\Http\Controllers\RoleController;
use Modules\Admin\Http\Controllers\PermissionController;

// Admin Authentication Routes (No middleware)
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:admin')->name('logout');
});

// Admin Management Routes (With middleware)
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:admin', 'admin', 'admin_tenant', 'Apis']], function () {
    // Admin Users Management
    Route::get('admin-user/update_status', [AdminController::class, 'updateStatus'])->name('admin-user.status');
    Route::post('admin-user/delete', [AdminController::class, 'destroy'])->name('admin-user.delete');
    Route::resource('admin-user', AdminController::class);

    // Roles Management
    Route::post('role/delete', [RoleController::class, 'destroy'])->name('role.delete');
    Route::resource('role', RoleController::class);

    // Permissions Management
    Route::post('permission/delete', [PermissionController::class, 'destroy'])->name('permission.delete');
    Route::resource('permission', PermissionController::class);
});
