<?php

use Illuminate\Support\Facades\Route;
use Modules\Music\Http\Controllers\Admin\{MusicAlbumController, MusicController, SongController};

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
    // Music Album routes
    Route::get('music_album/update_status', [MusicAlbumController::class, 'updateStatus'])->name('music_album.status');
    Route::post('music_album/delete', [MusicAlbumController::class, 'destroy'])->name('music_album.delete');
    Route::resource('music_album', MusicAlbumController::class);

    // Song routes
    Route::get('song/albums-by-tenant', [SongController::class, 'albumsByTenant'])->name('song.albums_by_tenant');
    Route::get('song/update_status', [SongController::class, 'updateStatus'])->name('song.status');
    Route::post('song/delete', [SongController::class, 'destroy'])->name('song.delete');
    Route::resource('song', SongController::class);

    // Music (AzuraRadio) routes
    Route::post('music/delete', [MusicController::class, 'destroy'])->name('music.delete');
    Route::resource('music', MusicController::class);
});
