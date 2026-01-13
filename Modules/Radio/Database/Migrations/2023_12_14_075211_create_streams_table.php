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
        Schema::create('streams', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('station_id');
            $table->string('playlist_id', 20);
            $table->string('title', 255);
            $table->string('sub_title', 255);
            $table->text('song_id');
            $table->date('date');
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->boolean('song_uploaded');
            $table->boolean('is_deleted');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('streams');
    }
};
