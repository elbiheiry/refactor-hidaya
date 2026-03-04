<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis']], function () {
    Route::post('dua-category', 'DuaApiController@getDuaCategory');
    Route::post('dua-sub-category', 'DuaApiController@getDuaSubCategory');
});

Route::group(['middleware' => ['Apis', 'auth:api']], function () {
    Route::post('dua-subcategory-favourite', 'DuaApiController@dua_subcategory_favourite');
    Route::get('dua-subcategory-favourite-list', 'DuaApiController@dua_subcategory_favourite_list');
});
