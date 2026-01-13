<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\RadioApiController;

Route::group(['middleware' => 'throttle:60,1'], function () {
    Route::post('get-station-detail', [RadioApiController::class, 'getStationDetail']);
    Route::post('add-stream', [RadioApiController::class, 'addStream']);
    Route::post('get-stream', [RadioApiController::class, 'getStream']);
    Route::post('current-timeslot', [RadioApiController::class, 'activeTimeslot']);
    Route::post('get-playlist-songs', [RadioApiController::class, 'getPlaylistSong']);
});
