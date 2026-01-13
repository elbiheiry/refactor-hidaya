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
        Schema::create('playlists', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('en_title', 255);
            $table->string('ar_title', 255);
            $table->string('fr_title', 255);
            $table->string('ur_title', 255);
            $table->string('hi_title', 255);
            $table->string('id_title', 255);
            $table->string('ms_title', 255);
            $table->string('tr_title', 255);
            $table->integer('time_slot_id');
            $table->integer('day');
            $table->json('modules');
            $table->json('reciters');
            $table->string('module', 30);
            $table->integer('reciter_id');
            $table->text('song_id');
            $table->string('playlist_id', 20);
            $table->boolean('song_uploaded');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('playlists');
    }
};
