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
        Schema::create('conversations_media', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('content_type', 100);
            $table->string('chat_type', 100);
            $table->string('user_id', 100);
            $table->string('file', 255);
            $table->string('thumb', 255);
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
        Schema::dropIfExists('conversations_media');
    }
};
