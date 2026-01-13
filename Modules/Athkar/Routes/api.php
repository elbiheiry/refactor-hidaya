<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {
    Route::post('athkar-category', 'AthkarApiController@getAthkarCategory');
    Route::post('athkar-sub-category', 'AthkarApiController@getAthkarSubCategory');
    Route::post('athkar-subcategory-favourite', 'AthkarApiController@athkar_subcategory_favourite');
    Route::get('athkar-subcategory-favourite-list', 'AthkarApiController@athkar_subcategory_favourite_list');
});
