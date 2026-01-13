<?php

use Illuminate\Support\Facades\Route;
use Modules\Dua\Http\Controllers\DuaApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['prefix' => 'v1', 'middleware' => ['auth:sanctum']], function () {
    Route::post('dua-category', [DuaApiController::class, 'getDuaCategory']);
    Route::post('dua-sub-category', [DuaApiController::class, 'getDuaSubCategory']);
    Route::post('dua-subcategory-favourite', [DuaApiController::class, 'dua_subcategory_favourite']);
    Route::get('dua-subcategory-favourite-list', [DuaApiController::class, 'dua_subcategory_favourite_list']);
});
