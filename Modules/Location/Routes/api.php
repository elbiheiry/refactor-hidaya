<?php

use Illuminate\Support\Facades\Route;
use Modules\Location\Http\Controllers\Api\TenantResolverController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::group(['middleware' => ['Apis']], function () {
    Route::get('tenants', [TenantResolverController::class, 'tenants']);
    Route::get('apple-version', [TenantResolverController::class, 'appleVersion']);
    Route::match(['get', 'post'], 'tenant/current', [TenantResolverController::class, 'currentTenant']);
});
