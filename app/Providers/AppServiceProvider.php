<?php

namespace App\Providers;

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
        ]);

        JsonResource::withoutWrapping();

        view()->share([
            'locales' => config('translatable.locales')
        ]);
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        Passport::ignoreMigrations();
    }
}
