<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

        $channels = DB::table('channels')->get();

        foreach ($channels as $channel) {
            foreach ($locales as $locale) {
                $nameColumn = $locale . '_name';
                if (isset($channel->$nameColumn)) {
                    DB::table('channel_translations')->insert([
                        'channel_id' => $channel->id,
                        'locale' => $locale,
                        'name' => $channel->$nameColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('channel_translations')->truncate();
    }
};
