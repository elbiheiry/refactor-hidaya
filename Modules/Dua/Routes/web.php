<?php

use Illuminate\Support\Facades\Route;
use Modules\Dua\Http\Controllers\{DuaCategoryController, DuaSubcategoryController};

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {

    /* dua_category management */
    Route::get('dua_category/update_status', [DuaCategoryController::class, 'updateStatus'])->name('dua_category.status');
    Route::post('dua_category/delete', [DuaCategoryController::class, 'destroy'])->name('dua_category.delete');
    Route::resource('dua_category', DuaCategoryController::class);

    /* dua_subcategory management */
    Route::get('dua_subcategory/categories-by-tenant', [DuaSubcategoryController::class, 'categoriesByTenant'])->name('dua_subcategory.categories_by_tenant');
    Route::get('dua_subcategory/update_status', [DuaSubcategoryController::class, 'updateStatus'])->name('dua_subcategory.status');
    Route::post('dua_subcategory/delete', [DuaSubcategoryController::class, 'destroy'])->name('dua_subcategory.delete');
    Route::resource('dua_subcategory', DuaSubcategoryController::class);
});
