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
        Schema::create('reciter_chapter_durations', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('reciter_chapter_id');
            $table->integer('cell_number');
            $table->integer('duration');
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
        Schema::dropIfExists('reciter_chapter_durations');
    }
};
