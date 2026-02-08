<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        // Migrate playlists
        $playlists = DB::table('playlists')->get();
        foreach ($playlists as $playlist) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($playlist->$titleColumn)) {
                    DB::table('playlist_translations')->insert([
                        'playlist_id' => $playlist->id,
                        'locale' => $locale,
                        'title' => $playlist->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Migrate time_slots
        $timeSlots = DB::table('time_slots')->get();
        foreach ($timeSlots as $slot) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($slot->$titleColumn)) {
                    DB::table('time_slot_translations')->insert([
                        'time_slot_id' => $slot->id,
                        'locale' => $locale,
                        'title' => $slot->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('playlist_translations')->truncate();
        DB::table('time_slot_translations')->truncate();
    }
};
