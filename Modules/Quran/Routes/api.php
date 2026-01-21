<?php

use Illuminate\Support\Facades\Route;
use Modules\Quran\Http\Controllers\Api\ChapterController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // Chapter & Verse Management
    Route::any('chapters', [ChapterController::class, 'chapters']);
    Route::post('reciter_chapter', [ChapterController::class, 'reciter_chapter']);
    Route::get('reciter_chapter_copy', [ChapterController::class, 'reciter_chapter_copy']);
    Route::post('reciter_chapter_favourite', [ChapterController::class, 'reciter_chapter_favourite']);
    Route::any('reciter-chapter-favourite-list', [ChapterController::class, 'reciterChapterFavouriteList']);
    Route::post('verses', [ChapterController::class, 'verses']);
    Route::get('verses-copy', [ChapterController::class, 'versesCopy']);
    Route::post('reciter-verse-favourite', [ChapterController::class, 'reciterVerseFavourite']);
    Route::any('reciter-verse-favourite-list', [ChapterController::class, 'reciterVerseFavouriteList']);
    Route::post('interactive-verses', [ChapterController::class, 'interactiveVerses']);
    Route::post('update-stage', [ChapterController::class, 'updateStage']);
    Route::post('save-accuracy', [ChapterController::class, 'saveAccuracy']);
    Route::post('search-shazam', [ChapterController::class, 'searchShazam']);
    Route::post('generate-verse-number', [ChapterController::class, 'generate_verse_number']);
});
