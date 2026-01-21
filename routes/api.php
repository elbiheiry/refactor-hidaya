<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

use App\Http\Controllers\Api\PlanController;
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

//Route::middleware('auth:api')->get('/user', function (Request $request) {
//    return $request->user();
//});


Route::group(['namespace' => 'Api', 'middleware' => ['Apis']], function () {

    Route::get('/api-log', 'ApiLogController@get');
    // Notification routes moved to Notification module
    Route::post('settings', 'CommonController@getSetting');

    Route::post('pages/{slug}', 'CommonController@getPages');
    Route::post('faq', 'CommonController@getFaq');
    Route::get('group-image', 'GroupController@getImage');
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis', 'auth:api']], function ($request) {

    Route::post('plans-cancel', [PlanController::class, 'cancel']);
    Route::post('plans-initiate', [PlanController::class, 'initiate']);
    Route::post('plans-list', 'PlanController@getPlanList');
    Route::post('plans-purchase', 'PlanController@purchasePlan');
    Route::post('plans-history', 'PlanController@planHistory');
    Route::post('stop-paln', 'PlanController@planStop');

    //Group apis
    Route::post('/add-group', 'GroupController@create');
    Route::post('/group-detail', 'GroupController@groupDetail');
    Route::post('/my-group', 'GroupController@myGroup');
    Route::post('/edit-group', 'GroupController@editGroup');
    Route::post('/delete-group', 'GroupController@delete');
    Route::post('/add-members', 'GroupController@addMembers');
    Route::post('/delete-member', 'GroupController@deleteMember');
    Route::any('/search-group', 'GroupController@searchGroup');
    Route::post('/group-request-accept-decline', 'GroupController@groupRequestAcceptDecline');

    // Route::post('/generate-twilio-token', 'TwilioController@generateToken');

    // Music routes moved to Music module

    Route::any('chapters', 'ChapterController@chapters');
    Route::post('reciter_chapter', 'ChapterController@reciter_chapter');
    Route::get('reciter_chapter_copy', 'ChapterController@reciter_chapter_copy');
    Route::post('reciter_chapter_favourite', 'ChapterController@reciter_chapter_favourite');
    Route::any('reciter-chapter-favourite-list', 'ChapterController@reciterChapterFavouriteList');
    Route::post('verses', 'ChapterController@verses');
    Route::get('verses-copy', 'ChapterController@versesCopy');
    Route::post('reciter-verse-favourite', 'ChapterController@reciterVerseFavourite');
    Route::any('reciter-verse-favourite-list', 'ChapterController@reciterVerseFavouriteList');
    Route::post('interactive-verses', 'ChapterController@interactiveVerses');
    Route::post('update-stage', 'ChapterController@updateStage');
    Route::post('save-accuracy', 'ChapterController@saveAccuracy');
    Route::post('search-shazam', 'ChapterController@searchShazam');
    Route::post('generate-verse-number', 'ChapterController@generate_verse_number');

    Route::post('reciters', 'CommonController@reciters');
    Route::post('chapter-reciters', 'CommonController@chapterReciters');
    Route::post('videos', 'CommonController@videos'); // Moved to Video Module, but kept here for backward compatibility
    Route::post('reciter-follower', 'CommonController@reciter_follower');
    Route::get('reciter-follower-list', 'CommonController@reciter_follower_list');
    Route::post('bookmark', 'CommonController@bookmark');

    Route::post('search', 'CommonController@search');

    Route::post('get-quiz', 'QuizController@getQuiz');
    Route::post('get-question', 'QuizController@getQuestion');
    Route::post('quiz-answer', 'QuizController@quizAnswer');
    Route::post('get-leaderboard', 'QuizController@getLeaderboard');

    Route::post('contact-us', 'CommonController@contactUs');

    /* Reels APIS moved to Reel module */
    // Route::post('/upload-song', function () {
    //     $anasheed = Song::find(37);
    //     $user = User::find(Auth::user()->id);

    //     $audio = file_get_contents($anasheed->file);
    //     $mp3_encoded = base64_encode($audio);

    //     $param = ['file' => $mp3_encoded, 'path' => str_replace('songs/', '', $anasheed->file)];

    //     $file = AzuraRadio::saveSong($user->station_id, $param);

    //     $response = AzuraRadio::attachSong($user->station_id, $file->id, ['playlist' => []]);

    //     dd($response);
    // });
    /* END */
});

// Route::get('/generate-verse-number', function () {

// });
