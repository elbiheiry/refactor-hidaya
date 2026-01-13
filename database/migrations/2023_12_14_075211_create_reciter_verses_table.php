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
        Schema::create('reciter_verses', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('verse_id');
            $table->integer('chapter_id')->default(0);
            $table->integer('reciter_id')->default(0);
            $table->string('file', 255);
            $table->string('type', 100);
            $table->double('file_duration', 8, 4)->default(0);
            $table->string('en_lyrics', 255)->nullable();
            $table->string('ar_lyrics', 255)->nullable();
            $table->string('fr_lyrics', 255);
            $table->string('ur_lyrics', 255);
            $table->string('hi_lyrics', 255);
            $table->string('id_lyrics', 255);
            $table->string('ms_lyrics', 255);
            $table->string('tr_lyrics', 255);
            $table->integer('status')->default(1);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate()->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reciter_verses');
    }
};
