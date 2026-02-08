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
        Schema::create('dua_subcategory_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('dua_subcategory_id');
            $table->foreign('dua_subcategory_id')->references('id')->on('dua_subcategories')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->text('description');
            $table->unique(['dua_subcategory_id', 'locale'], 'dua_subcategory_translation_unique');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dua_subcategory_translations');
    }
};
