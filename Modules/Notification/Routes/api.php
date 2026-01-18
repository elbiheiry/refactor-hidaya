<?php

use Illuminate\Support\Facades\Route;
use Modules\Notification\Http\Controllers\Api\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->group(function () {
    Route::post('notification_permissions', [NotificationController::class, 'notificationPermissions']);
    Route::post('notifications', [NotificationController::class, 'getNotification']);
    Route::post('remove-notification', [NotificationController::class, 'removeNotification']);
    Route::any('chat-notification', [NotificationController::class, 'chatNotification']);
});
