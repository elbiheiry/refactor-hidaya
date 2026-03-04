<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        // Migrate chapters
        $chapters = DB::table('chapters')->get();
        foreach ($chapters as $chapter) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($chapter->$titleColumn)) {
                    DB::table('chapter_translations')->updateOrInsert([
                        'chapter_id' => $chapter->id,
                        'locale' => $locale,
                    ], [
                        'title' => $chapter->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Migrate verses (in batches due to large data)
        DB::table('verses')
            ->orderBy('id')
            ->chunkById(1000, function ($verses) use ($locales) {
                foreach ($verses as $verse) {
                    foreach ($locales as $locale) {
                        $titleColumn = $locale . '_title';
                        if (isset($verse->$titleColumn)) {
                            DB::table('verse_translations')->updateOrInsert([
                                'verse_id' => $verse->id,
                                'locale' => $locale,
                            ], [
                                'title' => $verse->$titleColumn,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            });
    }

    public function down()
    {
        DB::table('chapter_translations')->truncate();
        DB::table('verse_translations')->truncate();
    }
};
