<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {
    Route::post('get-station-detail', 'RadioApiController@getStationDetail');
    Route::post('add-stream', 'RadioApiController@addStream');
    Route::post('get-stream', 'RadioApiController@getStream');
    Route::post('current-timeslot', 'RadioApiController@activeTimeslot');
    Route::post('get-playlist-songs', 'RadioApiController@getPlaylistSong');
});
