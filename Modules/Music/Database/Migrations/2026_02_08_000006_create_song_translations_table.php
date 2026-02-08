<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('song_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('song_id');
            $table->foreign('song_id')->references('id')->on('songs')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->unique(['song_id', 'locale'], 'song_translation_unique');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('song_translations');
    }
};
