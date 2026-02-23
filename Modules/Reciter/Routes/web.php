<?php

use Illuminate\Support\Facades\Route;
use Modules\Reciter\Http\Controllers\{ReciterController, ReciterChapterController, ReciterVerseController};

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {

    /* reciter management */
    Route::get('reciter/update_status', [ReciterController::class, 'updateStatus'])->name('reciter.status');
    Route::post('reciter/delete', [ReciterController::class, 'destroy'])->name('reciter.delete');
    Route::resource('reciter', ReciterController::class);

    /* reciter_verse management */
    Route::get('reciter_verse/update_status', [ReciterVerseController::class, 'updateStatus'])->name('reciter_verse.status');
    Route::post('reciter_verse/delete', [ReciterVerseController::class, 'destroy'])->name('reciter_verse.delete');
    Route::get('reciter_verse/getChapterByVerseId', [ReciterVerseController::class, 'getChapterByVerseId'])->name('reciter_verse.getChapterByVerseId');
    Route::resource('reciter_verse', ReciterVerseController::class);

    /* reciter_chapter management */
    Route::get('reciter_chapter/update_status', [ReciterChapterController::class, 'updateStatus'])->name('reciter_chapter.status');
    Route::post('reciter_chapter/delete', [ReciterChapterController::class, 'destroy'])->name('reciter_chapter.delete');
    Route::resource('reciter_chapter', ReciterChapterController::class);
});
