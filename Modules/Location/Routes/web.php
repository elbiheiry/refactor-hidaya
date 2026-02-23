<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth:admin', 'admin', 'admin_tenant'], 'prefix' => 'admin', 'as' => 'admin.'], function () {

    // Country Routes
    Route::get('country/updateStatus', 'CountryController@countryStatus')->name('country.updateStatus');
    Route::resource('country', 'CountryController');

    // Region Routes
    Route::get('region/update_status', 'RegionController@updateStatus')->name('region.status');
    Route::post('region/delete', 'RegionController@destroy')->name('region.delete');
    Route::resource('region', 'RegionController');

    // City Routes
    Route::get('city/update_status', 'CityController@updateStatus')->name('city.status');
    Route::post('city/delete', 'CityController@destroy')->name('city.delete');
    Route::get('city/getRegionByCountry', 'CityController@getRegionByCountry')->name('city.getRegionByCountry');
    Route::get('city/getRegionByCountryCode', 'CityController@getRegionByCountryCode')->name('city.getRegionByCountryCode');
    Route::get('city/getCityByRegion', 'CityController@getCityByRegion')->name('city.getCityByRegion');
    Route::resource('city', 'CityController');
});
