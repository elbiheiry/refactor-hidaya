<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'namespace' => 'Admin', 'middleware' => ['auth:admin', 'admin', 'admin_tenant', 'Apis']], function () {
    Route::get('quiz/update_status', 'QuizController@updateStatus')->name('quiz.status');
    Route::post('quiz/delete', 'QuizController@destroy')->name('quiz.delete');
    Route::resource('quiz', 'QuizController');

    Route::get('question/update_status', 'QuestionController@updateStatus')->name('question.status');
    Route::post('question/delete', 'QuestionController@destroy')->name('question.delete');
    Route::resource('question', 'QuestionController');
});
