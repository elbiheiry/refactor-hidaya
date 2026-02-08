<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('verse_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('verse_id');
            $table->foreign('verse_id')->references('id')->on('verses')->onDelete('cascade');
            $table->string('locale')->index();
            $table->text('title');
            $table->unique(['verse_id', 'locale']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('verse_translations');
    }
};
