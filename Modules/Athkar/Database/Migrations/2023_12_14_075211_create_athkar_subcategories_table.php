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
        Schema::create('athkar_subcategories', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('ar_title', 255);
            $table->string('en_title', 255);
            $table->string('fr_title', 255);
            $table->string('ur_title', 255);
            $table->string('hi_title', 255);
            $table->string('id_title', 255);
            $table->string('ms_title', 255);
            $table->string('tr_title', 255);
            $table->integer('athkar_category_id')->default(0);
            $table->text('ar_description');
            $table->text('en_description');
            $table->text('fr_description');
            $table->text('ur_description');
            $table->text('hi_description');
            $table->text('id_description');
            $table->text('ms_description');
            $table->text('tr_description');
            $table->string('type', 20);
            $table->string('audio')->nullable();
            $table->string('duration', 10);
            $table->boolean('status')->default(false);
            $table->integer('reciter_id')->default(0);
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
        Schema::dropIfExists('athkar_subcategories');
    }
};
