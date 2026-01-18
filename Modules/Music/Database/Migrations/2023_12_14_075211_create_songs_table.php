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
        Schema::create('songs', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('en_title', 255);
            $table->string('fr_title', 255);
            $table->string('ur_title', 255);
            $table->string('hi_title', 255);
            $table->string('id_title', 255);
            $table->string('ms_title', 255);
            $table->string('tr_title', 255);
            $table->string('ar_title', 255);
            $table->integer('music_album_id')->default(0);
            $table->integer('reciter_id')->default(0);
            $table->string('image', 255);
            $table->string('file', 255);
            $table->string('type', 100);
            $table->string('duration', 10);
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
        Schema::dropIfExists('songs');
    }
};
