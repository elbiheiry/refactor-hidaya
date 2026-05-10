<?php

use Illuminate\Support\Facades\Route;
use Modules\Athkar\Http\Controllers\AthkarCategoryController;
use Modules\Athkar\Http\Controllers\AthkarSubcategoryController;

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    // Athkar Category Routes
    Route::get('athkar_category/update_status', [AthkarCategoryController::class, 'updateStatus'])->name('athkar_category.status');
    Route::post('athkar_category/delete', [AthkarCategoryController::class, 'destroy'])->name('athkar_category.delete');
    Route::resource('athkar_category', AthkarCategoryController::class);

    // Athkar Subcategory Routes
    Route::get('athkar_subcategory/categories-by-tenant', [AthkarSubcategoryController::class, 'categoriesByTenant'])->name('athkar_subcategory.categories_by_tenant');
    Route::get('athkar_subcategory/update_status', [AthkarSubcategoryController::class, 'updateStatus'])->name('athkar_subcategory.status');
    Route::post('athkar_subcategory/delete', [AthkarSubcategoryController::class, 'destroy'])->name('athkar_subcategory.delete');
    Route::resource('athkar_subcategory', AthkarSubcategoryController::class);
});
