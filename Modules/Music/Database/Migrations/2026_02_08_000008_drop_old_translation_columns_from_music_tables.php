<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('music_album', function (Blueprint $table) {
            $table->dropColumn([
                'ar_title',
                'en_title',
                'fr_title',
                'ur_title',
                'hi_title',
                'id_title',
                'ms_title',
                'tr_title'
            ]);
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->dropColumn([
                'ar_title',
                'en_title',
                'fr_title',
                'ur_title',
                'hi_title',
                'id_title',
                'ms_title',
                'tr_title'
            ]);
        });
    }

    public function down()
    {
        $locales = config('translatable.locales');

        Schema::table('music_album', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_title', 255)->nullable();
            }
        });

        Schema::table('songs', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_title', 255)->nullable();
            }
        });
    }
};
