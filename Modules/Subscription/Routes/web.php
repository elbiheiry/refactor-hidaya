<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'namespace' => 'Admin', 'middleware' => ['auth:admin', 'admin', 'admin_tenant', 'Apis']], function () {
    Route::get('plan/update_status', 'PlanController@updateStatus')->name('plan.status');
    Route::post('plan/delete', 'PlanController@destroy')->name('plan.delete');
    Route::resource('plan', 'PlanController');
});
