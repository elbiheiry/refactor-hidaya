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
        Schema::create('time_slots', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('en_title', 200);
            $table->string('ar_title', 200);
            $table->string('fr_title', 200);
            $table->string('ur_title', 200);
            $table->string('hi_title', 200);
            $table->string('id_title', 200);
            $table->string('ms_title', 200);
            $table->string('tr_title', 200);
            $table->string('start_time', 10);
            $table->string('end_time', 10);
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
        Schema::dropIfExists('time_slots');
    }
};
