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
    Route::get('banner/update_status', 'BannerController@updateStatus')->name('banner.status');
    Route::post('banner/delete', 'BannerController@destroy')->name('banner.delete');
    Route::resource('banner', 'BannerController');
});
