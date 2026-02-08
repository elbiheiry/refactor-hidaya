<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cms_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('cms_id');
            $table->foreign('cms_id')->references('id')->on('cms')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->text('description');
            $table->unique(['cms_id', 'locale']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('cms_translations');
    }
};
