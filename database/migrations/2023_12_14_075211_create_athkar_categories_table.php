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
        Schema::create('athkar_categories', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('ar_title', 255);
            $table->string('en_title', 255);
            $table->string('fr_title', 255);
            $table->string('ur_title', 255);
            $table->string('hi_title', 255);
            $table->string('id_title', 255);
            $table->string('ms_title', 255);
            $table->string('tr_title', 255);
            $table->string('image', 255);
            $table->boolean('for_kids');
            $table->boolean('status')->default(false);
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
        Schema::dropIfExists('athkar_categories');
    }
};
