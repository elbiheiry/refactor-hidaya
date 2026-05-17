<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::get('album_banner/albums-by-tenant', 'AlbumBannerController@albumsByTenant')->name('album_banner.albums_by_tenant');
    Route::get('album_banner/update_status', 'AlbumBannerController@updateStatus')->name('album_banner.status');
    Route::post('album_banner/delete', 'AlbumBannerController@destroy')->name('album_banner.delete');
    Route::resource('album_banner', 'AlbumBannerController');
});
