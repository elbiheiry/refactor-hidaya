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

    Route::post('userCheck', 'UserController@userCheck');
    Route::post('userSocial', 'UserController@userSocial');
    Route::post('signup', 'UserController@signup');
    Route::post('login', 'UserController@login');
    Route::post('guest_login', 'UserController@guestLogin');
    Route::post('skip_guest_login', 'UserController@skipGuestLogin');
    Route::post('forgot', 'UserController@forgot');
    Route::post('otp_verify', 'UserController@otpVerify');
    Route::post('reset_password', 'UserController@resetPassword');
    Route::post('country', 'UserController@getCountry')->name('country');
    Route::post('region', 'UserController@getRegion')->name('region');
    Route::post('city', 'UserController@getCity')->name('city');
    Route::get('/api-log', 'ApiLogController@get');
    Route::post('resend_otp', 'UserController@resendOtp');
    Route::any('chat-notification', 'UserController@chatNotification');
    Route::post('settings', 'CommonController@getSetting');

    /* chat */
    Route::post('user-online-offline', 'UserController@userOnlineOffline');
    Route::post('user_block', 'UserController@userBlock');
    Route::post('check_user_block', 'UserController@checkUserBlock');
    Route::post('user-report', 'UserController@userReport');
    Route::post('pages/{slug}', 'CommonController@getPages');
    Route::post('faq', 'CommonController@getFaq');
    Route::get('user-image', 'UserController@getImage');
    Route::get('group-image', 'GroupController@getImage');

    Route::get('send-message', 'UserController@sendMessage');
});

Route::group(['namespace' => 'Api', 'middleware' => ['Apis', 'auth:api']], function ($request) {

    Route::post('logout', 'UserController@logout');
    Route::any('get_profile', 'UserController@getProfile');
    Route::any('send-verification-link', 'UserController@sendVerificationLink');
    Route::post('change_password', 'UserController@changePassword');
    Route::post('update_profile', 'UserController@updateProfile');
    Route::post('remove_profile', 'UserController@removeProfile');
    Route::post('notification_permissions', 'UserController@notificationPermissions');
    Route::post('profile_seen_permissions', 'UserController@profileSeenPermissions');
    Route::post('update-lang', 'UserController@defaultLangSet');

    Route::post('plans-cancel', [PlanController::class, 'cancel']);
    Route::post('plans-initiate', [PlanController::class, 'initiate']);
    Route::post('plans-list', 'PlanController@getPlanList');
    Route::post('plans-purchase', 'PlanController@purchasePlan');
    Route::post('plans-history', 'PlanController@planHistory');
    Route::post('stop-paln', 'PlanController@planStop');

    Route::post('check_phone_number', 'UserController@checkPhoneNumber');
    Route::post('update_phone_number', 'UserController@updatePhoneNumber');

    Route::post('home-data', 'UserController@userHomeData');
    Route::get('radio-channels', 'UserController@radioChannels');
    Route::post('dua-category', 'DuaController@getDuaCategory');
    Route::post('dua-sub-category', 'DuaController@getDuaSubCategory');
    Route::post('dua-subcategory-favourite', 'DuaController@dua_subcategory_favourite');
    Route::get('dua-subcategory-favourite-list', 'DuaController@dua_subcategory_favourite_list');

    /* api */
    Route::post('add-chat-media', 'UserController@addChatMedia');

    Route::post('notifications', 'UserController@getNotification');
    Route::post('remove-notification', 'UserController@removeNotification');

    Route::post('sync-contacts', 'UserController@syncContacts');
    Route::post('delete_account', 'UserController@deleteAccount');

    /* friends and chat*/
    Route::post('add-friend', 'UserController@addFriend');
    Route::post('friend-request-accept-decline', 'UserController@friendRequestAcceptDecline');
    Route::post('user-block', 'UserController@userBlock');
    Route::post('blocked-users', 'UserController@blockedUsers');
    Route::post('my-friends', 'UserController@myFriends');
    Route::post('make-favorite', 'UserController@makeFavorite');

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

    Route::post('/upload-audio', 'UserController@uploadAudio');

    Route::post('music_album', 'MusicAlbumController@getMusicAlbum');
    Route::get('album-banners', 'MusicAlbumController@album_banners');
    Route::post('songs', 'MusicAlbumController@songs');
    Route::post('song-favourite', 'MusicAlbumController@song_favourite');
    Route::get('song-favourite-list', 'MusicAlbumController@song_favourite_list');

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
    Route::post('videos', 'CommonController@videos');
    Route::post('reciter-follower', 'CommonController@reciter_follower');
    Route::get('reciter-follower-list', 'CommonController@reciter_follower_list');
    Route::post('bookmark', 'CommonController@bookmark');

    Route::post('athkar-category', 'AthkarController@getAthkarCategory');
    Route::post('athkar-sub-category', 'AthkarController@getAthkarSubCategory');
    Route::post('athkar-subcategory-favourite', 'AthkarController@athkar_subcategory_favourite');
    Route::get('athkar-subcategory-favourite-list', 'AthkarController@athkar_subcategory_favourite_list');

    Route::post('search', 'CommonController@search');

    Route::post('get-quiz', 'QuizController@getQuiz');
    Route::post('get-question', 'QuizController@getQuestion');
    Route::post('quiz-answer', 'QuizController@quizAnswer');
    Route::post('get-leaderboard', 'QuizController@getLeaderboard');

    Route::post('set-station', 'UserController@setStation');
    Route::post('get-station-detail', 'RadioController@getStationDetail');
    Route::post('add-stream', 'RadioController@addStream');
    Route::post('get-stream', 'RadioController@getStream');

    Route::post('current-timeslot', 'RadioController@activeTimeslot');
    Route::post('get-playlist-songs', 'RadioController@getPlaylistSong');
    Route::post('contact-us', 'CommonController@contactUs');

    /* Reels APIS */

    Route::any('reels', 'ReelController@listReel');
    Route::post('add-reel', 'ReelController@addReel');
    Route::post('delete-reel', 'ReelController@deleteReel');
    Route::post('like-dislike-reel', 'ReelController@reelLikeDislike');
    Route::post('add-reel-comment', 'ReelController@addComment');
    Route::post('get-reel-comment', 'ReelController@listComment');
    Route::post('delete-reel-comment', 'ReelController@deleteComment');
    Route::post('view-reel', 'ReelController@addView');
    Route::post('report-reel', 'ReelController@reportReel');
    Route::post('report-reel-comment', 'ReelController@reportReelComment');
    Route::get('reel-details', 'ReelController@reelDetails');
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
