<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Routing\Route;
use Illuminate\Support\Str;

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
        Scramble::configure()
            ->routes(function (Route $route) {
                // Include routes that start with 'api/' or any other custom logic
                return Str::startsWith($route->uri, 'api/') || Str::startsWith($route->uri, 'your-custom-prefix/');
            });

        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->secure(
                    SecurityScheme::http('bearer')
                );
            });
    }
}
