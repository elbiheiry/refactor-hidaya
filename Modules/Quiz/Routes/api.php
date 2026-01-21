<?php

use Illuminate\Support\Facades\Route;
use Modules\Quiz\Http\Controllers\Api\QuizController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // Quiz Management
    Route::post('get-quiz', [QuizController::class, 'getQuiz']);
    Route::post('get-question', [QuizController::class, 'getQuestion']);
    Route::post('quiz-answer', [QuizController::class, 'quizAnswer']);
    Route::post('get-leaderboard', [QuizController::class, 'getLeaderboard']);
});
