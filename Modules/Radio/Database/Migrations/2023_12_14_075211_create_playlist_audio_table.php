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
        Schema::create('playlist_audio', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('playlist_id')->index('playlist_audio_playlist_id_foreign');
            $table->string('audio_type');
            $table->unsignedBigInteger('audio_id');
            $table->timestamps();

            $table->index(['audio_type', 'audio_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('playlist_audio');
    }
};
