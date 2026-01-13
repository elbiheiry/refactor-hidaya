<?php

use Illuminate\Support\Facades\Route;
use Modules\Athkar\Http\Controllers\AthkarApiController;
use Modules\Athkar\Http\Controllers\AthkarSubcategoryFavouriteController;

Route::group(['middleware' => 'throttle:60,1'], function () {
    Route::post('athkar-category', [AthkarApiController::class, 'getAthkarCategory']);
    Route::post('athkar-sub-category', [AthkarApiController::class, 'getAthkarSubCategory']);
    Route::post('athkar-subcategory-favourite', [AthkarApiController::class, 'athkar_subcategory_favourite']);
    Route::get('athkar-subcategory-favourite-list', [AthkarApiController::class, 'athkar_subcategory_favourite_list']);
});
