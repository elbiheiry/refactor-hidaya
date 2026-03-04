<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\Admin\NotificationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin', 'admin_tenant'])->group(function () {
    Route::get('notification', [NotificationController::class, 'index'])->name('notification.index');
    Route::post('notification/send-notification', [NotificationController::class, 'sendNotification'])->name('notification.send-notification');
    Route::post('notification/subscribe', [NotificationController::class, 'subscribeTokensToTopic'])->name('notification.subscribe');
});
