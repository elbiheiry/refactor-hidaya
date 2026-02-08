<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('reciter_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('reciter_id');
            $table->foreign('reciter_id')->references('id')->on('reciters')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->unique(['reciter_id', 'locale']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('reciter_translations');
    }
};
