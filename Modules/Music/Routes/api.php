<?php

use Illuminate\Support\Facades\Route;
use Modules\Music\Http\Controllers\Api\MusicAlbumController;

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

Route::middleware(['Apis', 'auth:api'])->group(function () {
    Route::post('music_album', [MusicAlbumController::class, 'getMusicAlbum']);
    Route::post('songs', [MusicAlbumController::class, 'songs']);
    Route::post('song-favourite', [MusicAlbumController::class, 'song_favourite']);
    Route::get('song-favourite-list', [MusicAlbumController::class, 'song_favourite_list']);
    Route::get('album-banners', [MusicAlbumController::class, 'album_banners']);
});
