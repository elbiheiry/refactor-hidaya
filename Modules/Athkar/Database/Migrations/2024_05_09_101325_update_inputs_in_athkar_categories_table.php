<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $langs = [
            'ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'
        ];
        Schema::table('athkar_subcategories', function (Blueprint $table) use ($langs) {
            foreach ($langs as $lang) {
                $table->string($lang . '_title', 255)->fulltext()->change();
                $table->text($lang . '_description')->fulltext()->change();
            }
        });
        Schema::table('dua_subcategories', function (Blueprint $table) use ($langs) {
            foreach ($langs as $lang) {
                $table->string($lang . '_title', 255)->fulltext()->change();
                $table->text($lang . '_description')->fulltext()->change();
            }
        });
        Schema::table('reciters', function (Blueprint $table) use ($langs) {
            foreach ($langs as $lang) {
                $table->string($lang . '_title', 255)->fulltext()->change();
                $table->text($lang . '_description')->fulltext()->change();
            }
        });
        Schema::table('music_album', function (Blueprint $table) use ($langs) {
            foreach ($langs as $lang) {
                $table->string($lang . '_title', 255)->fulltext()->change();
            }
        });
        Schema::table('songs', function (Blueprint $table) use ($langs) {
            foreach ($langs as $lang) {
                $table->string($lang . '_title', 255)->fulltext()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('athkar_categories', function (Blueprint $table) {
            //
        });
    }
};
