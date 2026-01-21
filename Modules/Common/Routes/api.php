<?php

use Illuminate\Support\Facades\Route;
use Modules\Common\Http\Controllers\Api\{CommonController, GroupController, ApiLogController};

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes (no auth required)
Route::group(['middleware' => ['Apis']], function () {

    Route::get('/api-log', [ApiLogController::class, 'get']);
    Route::post('settings', [CommonController::class, 'getSetting']);
    Route::post('pages/{slug}', [CommonController::class, 'getPages']);
    Route::post('faq', [CommonController::class, 'getFaq']);
    Route::get('group-image', [GroupController::class, 'getImage']);
});

// Authenticated routes
Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // Group APIs
    Route::post('/add-group', [GroupController::class, 'create']);
    Route::post('/group-detail', [GroupController::class, 'groupDetail']);
    Route::post('/my-group', [GroupController::class, 'myGroup']);
    Route::post('/edit-group', [GroupController::class, 'editGroup']);
    Route::post('/delete-group', [GroupController::class, 'delete']);
    Route::post('/add-members', [GroupController::class, 'addMembers']);
    Route::post('/delete-member', [GroupController::class, 'deleteMember']);
    Route::any('/search-group', [GroupController::class, 'searchGroup']);
    Route::post('/group-request-accept-decline', [GroupController::class, 'groupRequestAcceptDecline']);

    // Common APIs
    Route::post('reciters', [CommonController::class, 'reciters']);
    Route::post('chapter-reciters', [CommonController::class, 'chapterReciters']);
    Route::post('videos', [CommonController::class, 'videos']);
    Route::post('reciter-follower', [CommonController::class, 'reciter_follower']);
    Route::get('reciter-follower-list', [CommonController::class, 'reciter_follower_list']);
    Route::post('bookmark', [CommonController::class, 'bookmark']);
    Route::post('search', [CommonController::class, 'search']);
    Route::post('contact-us', [CommonController::class, 'contactUs']);
});
