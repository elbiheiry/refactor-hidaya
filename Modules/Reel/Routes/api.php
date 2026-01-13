<?php

use Illuminate\Support\Facades\Route;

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

Route::group(['middleware' => ['Apis', 'auth:api']], function () {
    Route::match(['get', 'post'], 'reels', 'ReelApiController@listReel');
    Route::get('reel-details', 'ReelApiController@reelDetails');
    Route::post('add-reel', 'ReelApiController@addReel');
    Route::post('delete-reel', 'ReelApiController@deleteReel');
    Route::post('like-dislike-reel', 'ReelApiController@reelLikeDislike');
    Route::post('add-reel-comment', 'ReelApiController@addComment');
    Route::post('get-reel-comment', 'ReelApiController@listComment');
    Route::post('delete-reel-comment', 'ReelApiController@deleteComment');
    Route::post('view-reel', 'ReelApiController@addView');
    Route::post('report-reel', 'ReelApiController@reportReel');
    Route::post('report-reel-comment', 'ReelApiController@reportReelComment');
});
