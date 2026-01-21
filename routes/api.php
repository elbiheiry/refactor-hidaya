<?php

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
header('Access-Control-Allow-Methods: *');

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

    // API log, settings, pages, faq, and group routes moved to Common module
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis', 'auth:api']], function ($request) {

    // Plan/Subscription routes moved to Subscription module
    // Group routes moved to Common module
    // Common routes (reciters, videos, bookmark, search, contact-us) moved to Common module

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
