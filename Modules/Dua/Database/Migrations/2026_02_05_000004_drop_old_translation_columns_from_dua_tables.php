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
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->dropColumn([
                'en_title',
                'ar_title',
                'fr_title',
                'ur_title',
                'hi_title',
                'id_title',
                'ms_title',
                'tr_title'
            ]);
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->dropColumn([
                'en_title',
                'ar_title',
                'fr_title',
                'ur_title',
                'hi_title',
                'id_title',
                'ms_title',
                'tr_title',
                'en_description',
                'ar_description',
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
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->string('en_title', 255)->nullable();
            $table->string('ar_title', 255)->nullable();
            $table->string('fr_title', 255)->nullable();
            $table->string('ur_title', 255)->nullable();
            $table->string('hi_title', 255)->nullable();
            $table->string('id_title', 255)->nullable();
            $table->string('ms_title', 255)->nullable();
            $table->string('tr_title', 255)->nullable();
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->string('en_title', 255)->nullable();
            $table->string('ar_title', 255)->nullable();
            $table->string('fr_title', 255)->nullable();
            $table->string('ur_title', 255)->nullable();
            $table->string('hi_title', 255)->nullable();
            $table->string('id_title', 255)->nullable();
            $table->string('ms_title', 255)->nullable();
            $table->string('tr_title', 255)->nullable();
            $table->text('en_description')->nullable();
            $table->text('ar_description')->nullable();
            $table->text('fr_description')->nullable();
            $table->text('ur_description')->nullable();
            $table->text('hi_description')->nullable();
            $table->text('id_description')->nullable();
            $table->text('ms_description')->nullable();
            $table->text('tr_description')->nullable();
        });
    }
};
