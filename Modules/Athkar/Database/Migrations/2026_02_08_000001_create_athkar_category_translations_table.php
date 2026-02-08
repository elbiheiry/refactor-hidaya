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
        Schema::create('athkar_category_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('athkar_category_id');
            $table->foreign('athkar_category_id')->references('id')->on('athkar_categories')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->unique(['athkar_category_id', 'locale'], 'athkar_category_translation_unique');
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
        Schema::dropIfExists('athkar_category_translations');
    }
};
