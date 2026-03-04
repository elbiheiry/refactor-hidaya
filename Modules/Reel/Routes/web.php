<?php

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

use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::delete('reel/destroy_comment/{id}', 'ReelController@destroy_comment')->name('reel.destroy_comment');
    Route::get('reel/comments', 'ReelController@comments')->name('reel.comments');
    Route::get('reel/update_status', 'ReelController@updateStatus')->name('reel.status');
    Route::resource('reel', 'ReelController');
});
