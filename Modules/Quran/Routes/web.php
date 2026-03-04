<?php

use Illuminate\Support\Facades\Route;
use Modules\Quran\Http\Controllers\{ChapterController, VerseController};

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {

    /* chapter management */
    Route::get('chapter/update_status', [ChapterController::class, 'updateStatus'])->name('chapter.status');
    Route::post('chapter/delete', [ChapterController::class, 'destroy'])->name('chapter.delete');
    Route::resource('chapter', ChapterController::class);

    /* verse management */
    Route::get('verse/update_status', [VerseController::class, 'updateStatus'])->name('verse.status');
    Route::post('verse/delete', [VerseController::class, 'destroy'])->name('verse.delete');
    Route::resource('verse', VerseController::class);
});
