<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // commented to use the DB default length for the string, no need to identify it as 170
        // it was used before for legacy DBs
        // Schema::defaultStringLength(170);

        JsonResource::withoutWrapping();

        view()->share([
            'locales' => ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr']
        ]);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
