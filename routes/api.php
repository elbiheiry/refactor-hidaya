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
    // Chapter & Verse routes moved to Quran module

    Route::post('reciters', 'CommonController@reciters');
    Route::post('chapter-reciters', 'CommonController@chapterReciters');
    Route::post('videos', 'CommonController@videos'); // Moved to Video Module, but kept here for backward compatibility
    Route::post('reciter-follower', 'CommonController@reciter_follower');
    Route::get('reciter-follower-list', 'CommonController@reciter_follower_list');
    Route::post('bookmark', 'CommonController@bookmark');

    Route::post('search', 'CommonController@search');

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
