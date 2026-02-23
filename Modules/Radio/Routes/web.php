<?php

use Illuminate\Support\Facades\Route;
use Modules\Radio\Http\Controllers\{TimeSlotController, PlaylistController, StationController, ChannelController};

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    // Channel Routes
    Route::resource('channel', ChannelController::class)->only(['index', 'create', 'store', 'edit', 'update', 'show']);

    // Station Routes
    Route::get('station/update_status', [StationController::class, 'updateStatus'])->name('station.status');
    Route::post('station/delete', [StationController::class, 'destroy'])->name('station.delete');
    Route::resource('station', StationController::class);

    Route::get('station/{station_id}/playlists', [StationController::class, 'playLists'])->name('station.playlist');
    Route::get('station/{station_id}/playlist/create', [StationController::class, 'playListCreate'])->name('station.playListCreate');
    Route::post('station/{station_id}/playlist/create', [StationController::class, 'playListStore'])->name('station.playListStore');
    Route::get('station/{station_id}/playlist/{id}', [StationController::class, 'playlistDetail'])->name('station.playlist.show');

    // Timeslot Routes
    Route::resource('timeslots', TimeSlotController::class);

    // Playlist Routes
    Route::get('playlist/getSongByReciterId', [PlaylistController::class, 'getSongByReciterId'])->name('playlist.getSongByReciterId');
    Route::post('playlist/clearSavedData', [PlaylistController::class, 'clearSavedData'])->name('playlist.clearSavedData');

    Route::group(['prefix' => 'playlist', 'controller' => PlaylistController::class], function () {
        Route::get('/{station_id}', 'index')->name('playlist.index');
        Route::get('create/{station_id}', 'create')->name('playlist.create');
        Route::post('store/{station_id}', 'store')->name('playlist.store');
        Route::get('edit/{id}', 'edit')->name('playlist.edit');
        Route::put('update/{id}', 'update')->name('playlist.update');
        Route::get('show/{id}', 'show')->name('playlist.show');
        Route::delete('delete/{id}', 'destroy')->name('playlist.delete');
    });
});
