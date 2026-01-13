<?php

use App\Http\Controllers\Admin\ChannelController;
use App\Http\Controllers\Admin\PlaylistController;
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
Route::get('/support', 'PagesController@support')->name('support');
Route::get('/prayer_time', 'PagesController@prayerTime')->name('prayer_time');
Route::get('/faq', 'PagesController@faqPage')->name('faq');
Route::get('/audio_stream/{id}', 'PagesController@audioStream')->name('audio_stream');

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

Route::get('/.well-known/assetlinks.json', function () {
    return [[
        "relation" => ["delegate_permission/common.handle_all_urls"],
        "target" => [
            "namespace" => "android_app",
            "package_name" => "app.hidaya",
            "sha256_cert_fingerprints" => [
                "90:23:F5:85:98:E7:E6:99:CB:47:CC:2C:52:1C:15:A1:9A:32:BF:64:FD:55:5A:26:43:8E:2E:56:A5:97:66:AD",
                "F4:9C:5D:B3:7D:CE:D3:D1:A3:47:52:CB:B5:C7:DE:08:B5:20:28:24:1F:F6:9E:07:95:6D:81:BA:E3:4C:A9:02",
                "9D:BD:85:E0:7D:C3:F2:71:76:66:84:62:27:DC:4E:FE:FD:FC:80:C4:32:D4:0E:F3:44:88:48:A6:7F:FB:EF:72"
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

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth', 'admin', 'Apis']], function () {
    //Route::resource('roles','Admin\RoleController');
    Route::get('/', 'Admin\HomeController@index');
    Route::get('/dashboard', 'Admin\HomeController@index')->name('dashboard');
    Route::get('/profile', 'Admin\HomeController@profile')->name('profile');
    Route::post('/profile', 'Admin\HomeController@updateProfile')->name('updateProfile');
    Route::post('/update_email', 'Admin\HomeController@updateEmail');
    Route::post('/change_password', 'Admin\HomeController@changePassword');
    Route::post('/resetPwd', 'Admin\HomeController@resetPwd');

    Route::post('media/delete', 'Admin\HomeController@mediaDelete')->name('ajax.media.delete');
    Route::post('tree_view', 'Admin\HomeController@treeView')->name('ajax.tree.view');
    Route::post('/reset', 'Admin\HomeController@resetpassword')->name('reset');

    /* user management */
    Route::get('user/update_status', 'Admin\UserController@updateStatus')->name('user.status');
    Route::resource('user', 'Admin\UserController');

    /* role management */
    Route::get('role/update_status', 'Admin\RoleController@updateStatus')->name('role.status');
    Route::resource('role', 'Admin\RoleController');

    /* cms management */
    Route::get('cms/update_status', 'Admin\CmsController@updateStatus')->name('cms.status');
    Route::resource('cms', 'Admin\CmsController');

    Route::get('country/updateStatus', 'Admin\CountryController@countryStatus')->name('country.updateStatus');
    Route::resource('country', 'Admin\CountryController');

    Route::get('region/update_status', 'Admin\RegionController@updateStatus')->name('region.status');
    Route::post('region/delete', 'Admin\RegionController@destroy')->name('region.delete');
    Route::resource('region', 'Admin\RegionController');

    Route::get('city/update_status', 'Admin\CityController@updateStatus')->name('city.status');
    Route::post('city/delete', 'Admin\CityController@destroy')->name('city.delete');
    Route::get('city/getRegionByCountry', 'Admin\CityController@getRegionByCountry')->name('city.getRegionByCountry');
    Route::get('city/getRegionByCountryCode', 'Admin\CityController@getRegionByCountryCode')->name('city.getRegionByCountryCode');
    Route::get('city/getCityByRegion', 'Admin\CityController@getCityByRegion')->name('city.getCityByRegion');
    Route::resource('city', 'Admin\CityController');

    Route::resource('setting', 'Admin\SettingController');

    /* dua_category management */
    Route::get('dua_category/update_status', 'Admin\DuaCategoryController@updateStatus')->name('dua_category.status');
    Route::post('dua_category/delete', 'Admin\DuaCategoryController@destroy')->name('dua_category.delete');
    Route::resource('dua_category', 'Admin\DuaCategoryController');

    Route::get('dua_subcategory/update_status', 'Admin\DuaSubcategoryController@updateStatus')->name('dua_subcategory.status');
    Route::post('dua_subcategory/delete', 'Admin\DuaSubcategoryController@destroy')->name('dua_subcategory.delete');
    Route::resource('dua_subcategory', 'Admin\DuaSubcategoryController');

    /* athkar_category management */
    Route::get('athkar_category/update_status', 'Admin\AthkarCategoryController@updateStatus')->name('athkar_category.status');
    Route::post('athkar_category/delete', 'Admin\AthkarCategoryController@destroy')->name('athkar_category.delete');
    Route::resource('athkar_category', 'Admin\AthkarCategoryController');

    Route::get('athkar_subcategory/update_status', 'Admin\AthkarSubcategoryController@updateStatus')->name('athkar_subcategory.status');
    Route::post('athkar_subcategory/delete', 'Admin\AthkarSubcategoryController@destroy')->name('athkar_subcategory.delete');
    Route::resource('athkar_subcategory', 'Admin\AthkarSubcategoryController');

    // Video Albums
    Route::get('video-albums/update_status', 'Admin\VideoAlbumController@updateStatus')->name('video-albums.status');
    Route::post('video-albums/delete', 'Admin\VideoAlbumController@destroy')->name('video-albums.delete');
    Route::resource('video-albums', 'Admin\VideoAlbumController');

    // Kids Videos
    Route::get('kids-videos/update_status', 'Admin\KidsVideoController@updateStatus')->name('kids-videos.status');
    Route::post('kids-videos/delete', 'Admin\KidsVideoController@destroy')->name('kids-videos.delete');
    Route::resource('kids-videos', 'Admin\KidsVideoController');

    /** music_album */
    Route::get('music_album/update_status', 'Admin\MusicAlbumController@updateStatus')->name('music_album.status');
    Route::post('music_album/delete', 'Admin\MusicAlbumController@destroy')->name('music_album.delete');

    Route::resource('music_album', 'Admin\MusicAlbumController');

    Route::get('album_banner/update_status', 'Admin\AlbumBannerController@updateStatus')->name('album_banner.status');
    Route::post('album_banner/delete', 'Admin\AlbumBannerController@destroy')->name('album_banner.delete');
    Route::resource('album_banner', 'Admin\AlbumBannerController');

    Route::get('banner/update_status', 'Admin\BannerController@updateStatus')->name('banner.status');
    Route::post('banner/delete', 'Admin\BannerController@destroy')->name('banner.delete');
    Route::resource('banner', 'Admin\BannerController');

    Route::resource('mobile-screens', 'Admin\MobileScreenController')->except('show');

    Route::get('reciter/update_status', 'Admin\ReciterController@updateStatus')->name('reciter.status');
    Route::post('reciter/delete', 'Admin\ReciterController@destroy')->name('reciter.delete');
    Route::resource('reciter', 'Admin\ReciterController');

    Route::get('song/update_status', 'Admin\SongController@updateStatus')->name('song.status');
    Route::post('song/delete', 'Admin\SongController@destroy')->name('song.delete');
    Route::resource('song', 'Admin\SongController');

    /* chapter management */
    Route::get('chapter/update_status', 'Admin\ChapterController@updateStatus')->name('chapter.status');
    Route::post('chapter/delete', 'Admin\ChapterController@destroy')->name('chapter.delete');
    Route::resource('chapter', 'Admin\ChapterController');

    /* verses management */
    Route::get('verse/update_status', 'Admin\VerseController@updateStatus')->name('verse.status');
    Route::post('verse/delete', 'Admin\VerseController@destroy')->name('verse.delete');
    Route::resource('verse', 'Admin\VerseController');

    /* reciter verses management */
    Route::get('reciter_verse/update_status', 'Admin\ReciterVerseController@updateStatus')->name('reciter_verse.status');
    Route::post('reciter_verse/delete', 'Admin\ReciterVerseController@destroy')->name('reciter_verse.delete');
    Route::get('reciter_verse/getChapterByVerseId', 'Admin\ReciterVerseController@getChapterByVerseId')->name('reciter_verse.getChapterByVerseId');
    Route::resource('reciter_verse', 'Admin\ReciterVerseController');

    Route::get('reciter_chapter/update_status', 'Admin\ReciterChapterController@updateStatus')->name('reciter_chapter.status');
    Route::post('reciter_chapter/delete', 'Admin\ReciterChapterController@destroy')->name('reciter_chapter.delete');
    Route::resource('reciter_chapter', 'Admin\ReciterChapterController');

    /* video management */
    Route::get('video/update_status', 'Admin\VideoController@updateStatus')->name('video.status');
    Route::post('video/delete', 'Admin\VideoController@destroy')->name('video.delete');
    Route::resource('video', 'Admin\VideoController');

    Route::get('notification', 'Admin\NotificationController@index')->name('notification.index');
    Route::post('notification/send-notification', 'Admin\NotificationController@sendNotification')->name('notification.send-notification');
    Route::post('notification/subscribe', 'Admin\NotificationController@subscribeTokensToTopic')->name('notification.subscribe');

    Route::get('quiz/update_status', 'Admin\QuizController@updateStatus')->name('quiz.status');
    Route::post('quiz/delete', 'Admin\QuizController@destroy')->name('quiz.delete');
    Route::resource('quiz', 'Admin\QuizController');

    Route::get('question/update_status', 'Admin\QuestionController@updateStatus')->name('question.status');
    Route::post('question/delete', 'Admin\QuestionController@destroy')->name('question.delete');
    Route::resource('question', 'Admin\QuestionController');

    Route::get('plan/update_status', 'Admin\PlanController@updateStatus')->name('plan.status');
    Route::post('plan/delete', 'Admin\PlanController@destroy')->name('plan.delete');
    Route::resource('plan', 'Admin\PlanController');

    /* station management
    Route::get('station/update_status', 'Admin\StationController@updateStatus')->name('station.status');
    Route::post('station/delete', 'Admin\StationController@destroy')->name('station.delete');
    Route::resource('station', 'Admin\StationController');
    Route::get('station/{station_id}/playlists', 'Admin\StationController@playLists')->name('station.playlist');

    Route::get('station/{station_id}/playlist/create', 'Admin\StationController@playListCreate')->name('station.playListCreate');

    Route::post('station/{station_id}/playlist/create', 'Admin\StationController@playListStore')->name('station.playListStore');

    Route::get('station/{station_id}/playlist/{id}', 'Admin\StationController@playlistDetail')->name('playlist.show');

    Route::get('station/{station_id}/files', 'Admin\StationController@musicFiles')->name('station.musicFiles');
    Route::get('station/{station_id}/file/{file_id}', 'Admin\StationController@musicDetail')->name('station.musicDetail');

    Route::get('station/{station_id}/link-file/{file_id}', 'Admin\StationController@attachMusic')->name('attachMusic');

    Route::post('station/{station_id}/link-file/{id}', 'Admin\StationController@attachMusicSave')->name('attachMusicSave');

    Route::get('station/{station_id}/add-music', 'Admin\StationController@addMusic')->name('addMusic');

    Route::post('station/{station_id}/add-music', 'Admin\StationController@storeMusic')->name('addMusic');
     */
    Route::get('station', 'Admin\StationController@index')->name('station.index');
    Route::resource('timeslots', 'Admin\TimeSlotController');

    Route::get('playlist/getSongByReciterId', 'Admin\PlaylistController@getSongByReciterId')->name('playlist.getSongByReciterId');
    Route::post('playlist/clearSavedData', 'Admin\PlaylistController@clearSavedData')->name('playlist.clearSavedData');

    Route::group(['prefix' => 'playlist', 'controller' => PlaylistController::class], function () {
        Route::get('/{station_id}', 'index')->name('playlist.index');
        Route::get('create/{station_id}', 'create')->name('playlist.create');
        Route::post('store/{station_id}', 'store')->name('playlist.store');
        Route::get('edit/{id}', 'edit')->name('playlist.edit');
        Route::put('update/{id}', 'update')->name('playlist.update');
        Route::get('show/{id}', 'show')->name('playlist.show');
        Route::delete('delete/{id}', 'destroy')->name('playlist.delete');
        // Route::resource('playlist', 'Admin\PlaylistController');
    });

    Route::post('add-schedule/{playlist}', 'Admin\PlaylistController@addSchedule')->name('playlist.addSchedule');
    Route::post('edit-schedule/{playlist}', 'Admin\PlaylistController@editSchedule')->name('playlist.editSchedule');

    Route::delete('playlist/delete/{id}', 'Admin\PlaylistController@destroy')->name('playlist.delete');

    Route::resource('music', 'Admin\MusicController');
    Route::delete('music/delete/{id}', 'Admin\MusicController@destroy')->name('music.delete');

    /* faq management */
    Route::get('faq/update_status', 'Admin\FaqController@updateStatus')->name('faq.status');
    Route::resource('faq', 'Admin\FaqController');
    Route::resource('contact', 'Admin\ContactController');

    Route::delete('reel/destroy_comment/{id}', 'Admin\ReelController@destroy_comment')->name('reel.destroy_comment');
    Route::get('reel/comments', 'Admin\ReelController@comments')->name('reel.comments');
    Route::get('reel/update_status', 'Admin\ReelController@updateStatus')->name('reel.status');
    // Route::post('reel/delete', 'Admin\ReelController@destroy')->name('reel.delete');
    Route::resource('reel', 'Admin\ReelController');

    /* channel management */
    Route::resource('channel', ChannelController::class)->only(['index', 'create', 'store', 'edit', 'update', 'show']);
});

Route::group(['prefix' => 'subadmin', 'as' => 'subadmin.', 'middleware' => ['auth', 'subadmin', 'Apis']], function () {
    // HomeController Related to profile
    Route::get('/', 'Admin\HomeController@index');
    Route::get('/dashboard', 'Admin\HomeController@index')->name('dashboard');
    Route::get('/profile', 'Admin\HomeController@profile')->name('profile');
    Route::post('/profile', 'Admin\HomeController@updateProfile')->name('updateProfile');
    Route::post('/update_email', 'Admin\HomeController@updateEmail');
    Route::post('/change_password', 'Admin\HomeController@changePassword');
    Route::get('/resetPwd', 'Admin\HomeController@resetPwd');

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
    Route::get('/', 'FrontendController@index')->name('index');
    Route::get('activity/details', 'FrontendController@activityDetails')->name('activity.details');
});

Route::get('/verify', 'Auth\VerifyController@verify')->name('verification.verify');
