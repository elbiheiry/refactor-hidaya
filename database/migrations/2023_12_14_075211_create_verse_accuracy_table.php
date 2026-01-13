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
        Schema::create('verse_accuracy', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('chapter_id');
            $table->integer('verse_id');
            $table->float('accuracy', 10);
            $table->text('description');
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
        Schema::dropIfExists('verse_accuracy');
    }
};
