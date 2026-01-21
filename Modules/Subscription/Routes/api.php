<?php

use Illuminate\Support\Facades\Route;
use Modules\Subscription\Http\Controllers\Api\PlanController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['Apis', 'auth:api']], function () {

    // Subscription/Plan Management
    Route::post('plans-cancel', [PlanController::class, 'cancel']);
    Route::post('plans-initiate', [PlanController::class, 'initiate']);
    Route::post('plans-list', [PlanController::class, 'getPlanList']);
    Route::post('plans-purchase', [PlanController::class, 'purchasePlan']);
    Route::post('plans-history', [PlanController::class, 'planHistory']);
    Route::post('stop-paln', [PlanController::class, 'planStop']);
});
