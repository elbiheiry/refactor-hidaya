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
        Schema::create('athkar_subcategory_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('athkar_subcategory_id');
            $table->foreign('athkar_subcategory_id')->references('id')->on('athkar_subcategories')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 255);
            $table->text('description');
            $table->unique(['athkar_subcategory_id', 'locale'], 'athkar_subcategory_translation_unique');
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
        Schema::dropIfExists('athkar_subcategory_translations');
    }
};
