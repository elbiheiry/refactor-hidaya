<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('music_album_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('music_album_id');
            $table->foreign('music_album_id')->references('id')->on('music_album')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->unique(['music_album_id', 'locale'], 'music_album_translation_unique');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('music_album_translations');
    }
};
