<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('athkar_categories', function (Blueprint $table) {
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

        Schema::table('athkar_subcategories', function (Blueprint $table) {
            $table->dropColumn([
                'ar_title',
                'en_title',
                'fr_title',
                'ur_title',
                'hi_title',
                'id_title',
                'ms_title',
                'tr_title',
                'ar_description',
                'en_description',
                'fr_description',
                'ur_description',
                'hi_description',
                'id_description',
                'ms_description',
                'tr_description'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        $locales = config('translatable.locales');

        Schema::table('athkar_categories', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_title', 255)->nullable();
            }
        });

        Schema::table('athkar_subcategories', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_title', 255)->nullable();
                $table->text($locale . '_description')->nullable();
            }
        });
    }
};
