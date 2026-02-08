<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        $videos = DB::table('videos')->get();
        foreach ($videos as $video) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($video->$titleColumn)) {
                    DB::table('video_translations')->insert([
                        'video_id' => $video->id,
                        'locale' => $locale,
                        'title' => $video->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('video_translations')->truncate();
    }
};
