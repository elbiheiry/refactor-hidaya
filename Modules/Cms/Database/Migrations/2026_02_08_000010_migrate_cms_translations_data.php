<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        $cmsItems = DB::table('cms')->get();
        foreach ($cmsItems as $item) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                $descColumn = $locale . '_description';
                if (isset($item->$titleColumn)) {
                    DB::table('cms_translations')->insert([
                        'cms_id' => $item->id,
                        'locale' => $locale,
                        'title' => $item->$titleColumn,
                        'description' => $item->$descColumn ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('cms_translations')->truncate();
    }
};
