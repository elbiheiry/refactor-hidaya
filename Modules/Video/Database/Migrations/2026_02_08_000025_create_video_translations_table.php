<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('video_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('video_id');
            $table->foreign('video_id')->references('id')->on('videos')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->unique(['video_id', 'locale']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('video_translations');
    }
};
