<?php

namespace App\Providers;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Dua\Entities\DuaSubcategory;
use Modules\Music\Entities\Song;
use Modules\Reciter\Entities\ReciterChapter;
use Modules\Reciter\Entities\ReciterVerse;

class AppServiceProvider extends ServiceProvider
{
    protected bool $isApiRequest = false;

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

        // Register morph map for polymorphic relations
        // This prevents full class names from being stored in the database
        Relation::morphMap([
            'dua_subcategory' => DuaSubcategory::class,
            'song' => Song::class,
            'reciter_chapter' => ReciterChapter::class,
            'reciter_verse' => ReciterVerse::class,
            'athkar_subcategory' => AthkarSubcategory::class,
            'App\\Models\\DuaSubcategory' => DuaSubcategory::class,
            'App\\Models\\Song' => Song::class,
            'App\\Models\\ReciterChapter' => ReciterChapter::class,
            'App\\Models\\ReciterVerse' => ReciterVerse::class,
            'App\\Models\\AthkarSubcategory' => AthkarSubcategory::class,
        ]);

        JsonResource::withoutWrapping();

        view()->share([
            'locales' => config('translatable.locales')
        ]);

        // Share tenant context to all admin views
        view()->composer('admin.*', function ($view) {
            $view->with('adminTenants', Tenant::query()->where('status', 1)->orderBy('name')->get());
            $currentTenant = app()->bound('tenant') ? app('tenant') : null;
            $view->with('adminCurrentTenant', $currentTenant);
            $view->with('adminCurrentTenantId', $currentTenant ? $currentTenant->id : null);
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->isApiRequest = $this->detectApiRequest();

        if ($this->app->runningInConsole()) {
            $this->app->register(\Laravel\Tinker\TinkerServiceProvider::class);
        }

        Passport::ignoreMigrations();

        if (!$this->isApiRequest || $this->app->runningInConsole()) {
            $this->app->register(\Collective\Html\HtmlServiceProvider::class);
            $this->app->register(\L5Swagger\L5SwaggerServiceProvider::class);

            if ((bool) env('TELESCOPE_ENABLED', false)) {
                $this->app->register(\App\Providers\TelescopeServiceProvider::class);
            }
        }
    }

    protected function detectApiRequest(): bool
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = ltrim(parse_url($uri, PHP_URL_PATH) ?? '', '/');

        return str_starts_with($path, 'api/');
    }
}
