<?php

use Illuminate\Support\Facades\Route;
use Modules\Video\Http\Controllers\{VideoController, VideoAlbumController};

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

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    // Video Routes
    Route::get('video/update_status', [VideoController::class, 'updateStatus'])->name('video.status');
    Route::post('video/delete', [VideoController::class, 'destroy'])->name('video.delete');
    Route::resource('video', VideoController::class);

    // Video Albums Routes
    Route::get('video-albums/update_status', [VideoAlbumController::class, 'updateStatus'])->name('video-albums.status');
    Route::post('video-albums/delete', [VideoAlbumController::class, 'destroy'])->name('video-albums.delete');
    Route::resource('video-albums', VideoAlbumController::class);
});
