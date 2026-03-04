<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        $reciters = DB::table('reciters')->get();
        foreach ($reciters as $reciter) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($reciter->$titleColumn)) {
                    DB::table('reciter_translations')->updateOrInsert([
                        'reciter_id' => $reciter->id,
                        'locale' => $locale,
                    ], [
                        'title' => $reciter->$titleColumn,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('reciter_translations')->truncate();
    }
};
