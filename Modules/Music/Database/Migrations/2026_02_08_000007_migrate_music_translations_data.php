<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        // Migrate music_album
        $albums = DB::table('music_album')->get();
        foreach ($albums as $album) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($album->$titleColumn)) {
                    DB::table('music_album_translations')->insert([
                        'music_album_id' => $album->id,
                        'locale' => $locale,
                        'title' => $album->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Migrate songs
        $songs = DB::table('songs')->get();
        foreach ($songs as $song) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($song->$titleColumn)) {
                    DB::table('song_translations')->insert([
                        'song_id' => $song->id,
                        'locale' => $locale,
                        'title' => $song->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('music_album_translations')->truncate();
        DB::table('song_translations')->truncate();
    }
};
