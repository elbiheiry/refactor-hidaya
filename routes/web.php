<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/password-changed', 'PagesController@passwordChanged');
Route::get('/about-us', 'PagesController@about')->name('about-us');
Route::get('/privacy-policy', 'PagesController@privacyPolicyPage')->name('privacy-policy');
Route::get('/terms-and-condition', 'PagesController@termsOfUsePage')->name('terms-and-condition');
Route::get('/terms-and-conditions', 'PagesController@termsOfUsePage')->name('terms-and-conditions');
Route::get('/support', 'PagesController@support')->name('support');
Route::get('/prayer_time', 'PagesController@prayerTime')->name('prayer_time');
Route::get('/faq', 'PagesController@faqPage')->name('faq');
Route::get('/audio_stream/{id}', 'PagesController@audioStream')->name('audio_stream');

// Deep link routes for app redirection
Route::get('/app', 'PagesController@deepLink')->name('deeplink');
Route::get('/app/{type}/{id}', 'PagesController@deepLink')->name('deeplink.content');


Route::get('/renew-plan', 'CronController@renewPlan')->name('renew-plan');
Route::get('/upload-stream-song', 'CronController@uploadStreamSong')->name('upload-stream-song');
Route::get('/upload-playlist-song', 'CronController@uploadPlaylistSong')->name('upload-playlist-song');
Route::get('/delete-station', 'CronController@deleteStation')->name('delete-station');
Route::get('/add-reel-watermark', 'CronController@addWaterMarkInReel')->name('add-reel-watermark');

Route::get('/verse-import', 'ScriptController@verseImport')->name('verse-import');
Route::get('/dua-import', 'ScriptController@duaImport')->name('dua-import');
Route::get('/subdua-import', 'ScriptController@subduaImport')->name('subdua-import');
Route::get('/reciter-import', 'ScriptController@reciterImport')->name('reciter-import');

Route::get('/create-search-column', 'ScriptController@CreateSearchColumn')->name('create-search-column');
Route::get('/create-search-column-for-chapters', 'ScriptController@CreateSearchColumnForChapters')->name('create-search-column-for-chapters');
Route::get('/create-search-column-for-reciters', 'ScriptController@CreateSearchColumnForReciters')->name('create-search-column-for-reciters');
Route::get('/create-search-column-for-duas', 'ScriptController@CreateSearchColumnForDuas')->name('create-search-column-for-duas');
Route::get('/create-search-column-for-athkar', 'ScriptController@CreateSearchColumnForAthkar')->name('create-search-column-for-athkar');
Route::get('/create-search-column-for-albums', 'ScriptController@CreateSearchColumnForAnasheed')->name('create-search-column-for-albums');
Route::get('/create-search-column-for-songs', 'ScriptController@CreateSearchColumnForSongs')->name('create-search-column-for-songs');

Route::get('/.well-known/apple-app-site-association', function () {
    return response()->json([
        "applinks" => [
            "apps" => [],
            "details" => [
                [
                    "appID" => "PKCMD48Y47.com.hidaya.app.hidayaFlutter",
                    "paths" => [
                        "/app/reel/*",
                        "/app/reel-details/*",
                        "/app/chapters/*",
                        "/app/reciter-details/*",
                        "/api/reel-details",
                        "/api/chapters",
                        "/api/reciter-details"
                    ]
                ]
            ]
        ]
    ]);
});

Route::get('/.well-known/assetlinks.json', function () {
    return [[
        "relation" => ["delegate_permission/common.handle_all_urls"],
        "target" => [
            "namespace" => "android_app",
            "package_name" => "com.hidaya.app.hidaya_flutter",
            "sha256_cert_fingerprints" => [
                "B4:1C:3D:79:98:F4:BF:18:1D:8C:04:28:EC:66:6C:60:DB:35:7E:16:61:AE:CD:10:3E:B6:8A:C5:50:25:92:11"
            ]
        ]
    ]];
});


Route::get('/app-ads.txt', function () {
    return "google.com, pub-3940256099942544, DIRECT, f08c47fec0942fa0";
});

Auth::routes();
Route::get('/lang-change', function () {
    Session::put('lang-type', request('lang'));
    return back();
})->name('lange-change');

// Admin routes with new admin guard authentication
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'namespace' => '\Modules\Common\Http\Controllers\Admin', 'middleware' => ['auth:admin', 'admin', 'admin_tenant', 'Apis']], function () {
    //Route::resource('roles','RoleController');
    Route::get('/', 'HomeController@index');
    Route::get('/dashboard', 'HomeController@index')->name('dashboard');
    Route::get('/profile', 'HomeController@profile')->name('profile');
    Route::post('/profile', 'HomeController@updateProfile')->name('updateProfile');
    Route::post('/update_email', 'HomeController@updateEmail');
    Route::post('/change_password', 'HomeController@changePassword');
    Route::post('/resetPwd', 'HomeController@resetPwd');

    Route::post('media/delete', 'HomeController@mediaDelete')->name('ajax.media.delete');
    Route::post('tree_view', 'HomeController@treeView')->name('ajax.tree.view');
    Route::post('/reset', 'HomeController@resetpassword')->name('reset');

    /* user management - moved to User module */

    /* role management */
    Route::get('role/update_status', 'RoleController@updateStatus')->name('role.status');
    Route::resource('role', 'RoleController');

    /* cms moved to Cms module */

    /* Country, Region, City - Moved to Location Module */

    Route::resource('setting', 'SettingController');

    // Kids Videos
    Route::get('kids-videos/update_status', 'KidsVideoController@updateStatus')->name('kids-videos.status');
    Route::post('kids-videos/delete', 'KidsVideoController@destroy')->name('kids-videos.delete');
    Route::resource('kids-videos', 'KidsVideoController');

    /** Music routes moved to Music module */

    Route::resource('mobile-screens', 'MobileScreenController')->except('show');

    /* reciter management - Moved to Reciter Module */

    /* Song routes moved to Music module */

    /* chapter management - Moved to Quran Module */

    /* verses management - Moved to Quran Module */

    /* reciter verses management - Moved to Reciter Module */

    /* reciter_chapter management - Moved to Reciter Module */

    /* video management - Moved to Video Module */

    // Notification routes moved to Notification module

    /* Quiz routes - moved to Quiz module */

    /* Question routes - moved to Quiz module */

    /* Plan routes - moved to Subscription module */

    /* station, playlist, timeslots moved to Radio module */

    /* Music routes - moved to Music module */
    // Route::resource('music', 'MusicController');
    // Route::delete('music/delete/{id}', 'MusicController@destroy')->name('music.delete');

    /* faq moved to Faq module */
    Route::resource('contact', 'ContactController');

    /* reel moved to Reel module */
});

Route::group(['prefix' => 'subadmin', 'as' => 'subadmin.', 'middleware' => ['auth', 'subadmin', 'Apis']], function () {
    // HomeController Related to profile
    Route::get('/', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'index']);
    Route::get('/dashboard', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'index'])->name('dashboard');
    Route::get('/profile', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'profile'])->name('profile');
    Route::post('/profile', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'updateProfile'])->name('updateProfile');
    Route::post('/update_email', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'updateEmail']);
    Route::post('/change_password', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'changePassword']);
    Route::get('/resetPwd', [\Modules\Common\Http\Controllers\Admin\HomeController::class, 'resetPwd']);

    //     Route::post('media/delete', 'Admin\HomeController@mediaDelete')->name('ajax.media.delete');
    //     Route::get('user/profile-setting', 'Admin\UserController@profile_setting')->name('user.profile-setting');

});

Route::group(['middleware' => 'auth'], function () {
    Route::get('/profile', 'ProfileController@index')->name('profile');
    Route::post('/profile-update', 'ProfileController@updateProfile')->name('profile_update');
    Route::get('/change-password', 'ProfileController@changePasswordView');
    Route::post('/change-password', 'ProfileController@changePassword')->name('change-password');
    Route::get('/resetpassword-confirmation', 'ProfileController@confirmResetpassword')->name('checkreset');
});

Route::get('/all-cache-clear', function () {
    Artisan::call('cache:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('config:cache');
    Artisan::call('config:clear');
    return '<h1>All Cache clear</h1>';
});

Route::get('logout', function () {
    Auth::logout(); //logout the current user
    Session::flush(); //delete the session
    Cache::flush();
    return Redirect::to('login'); //redirect to login page
});

Route::group(array('namespace' => 'Frontend'), function () {
    Route::get('/', function () {
        return redirect()->route('admin.login');
    })->name('index');
    Route::get('activity/details', 'FrontendController@activityDetails')->name('activity.details');
});

Route::get('/verify', 'Auth\VerifyController@verify')->name('verification.verify');
