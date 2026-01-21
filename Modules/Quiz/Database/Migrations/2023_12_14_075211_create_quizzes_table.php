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
        Schema::create('quizzes', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('en_title', 255);
            $table->string('ar_title', 255);
            $table->string('fr_title', 200);
            $table->string('ur_title', 200);
            $table->string('hi_title', 200);
            $table->string('id_title', 200);
            $table->string('ms_title', 200);
            $table->string('tr_title', 200);
            $table->integer('duration')->nullable();
            $table->text('type');
            $table->string('image', 255);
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
        Schema::dropIfExists('quizzes');
    }
};
