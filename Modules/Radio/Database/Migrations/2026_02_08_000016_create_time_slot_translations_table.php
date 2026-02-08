<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('time_slot_translations', function (Blueprint $table) {
            $table->id();
            $table->integer('time_slot_id');
            $table->foreign('time_slot_id')->references('id')->on('time_slots')->onDelete('cascade');
            $table->string('locale')->index();
            $table->string('title', 200);
            $table->unique(['time_slot_id', 'locale']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('time_slot_translations');
    }
};
