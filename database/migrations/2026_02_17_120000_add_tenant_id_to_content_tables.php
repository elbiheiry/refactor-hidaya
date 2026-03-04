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
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('athkar_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('athkar_subcategories', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('music_album', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('song_durations', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('channels', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('time_slots', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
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
            $table->dropColumn('tenant_id');
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('athkar_categories', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('athkar_subcategories', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('music_album', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('songs', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('song_durations', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('channels', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('playlists', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('time_slots', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });

        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn('tenant_id');
        });
    }
};
