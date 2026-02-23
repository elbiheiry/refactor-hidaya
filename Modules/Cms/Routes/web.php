<?php

use Illuminate\Support\Facades\Route;
use Modules\Cms\Http\Controllers\CmsController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {

    /* cms management */
    Route::get('cms/update_status', [CmsController::class, 'updateStatus'])->name('cms.status');
    Route::resource('cms', CmsController::class);
});
