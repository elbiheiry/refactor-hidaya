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
        Schema::create('questions', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('quiz_id');
            $table->string('en_question', 255);
            $table->string('ar_question', 255);
            $table->string('fr_question', 255);
            $table->string('ur_question', 255);
            $table->string('hi_question', 255);
            $table->string('id_question', 255);
            $table->string('ms_question', 255);
            $table->string('tr_question', 255);
            $table->text('type');
            $table->string('file', 255);
            $table->string('en_option1', 255);
            $table->string('en_option2', 255);
            $table->string('en_option3', 255);
            $table->string('en_option4', 255);
            $table->string('ar_option1', 255);
            $table->string('ar_option2', 255);
            $table->string('ar_option3', 255);
            $table->string('ar_option4', 255);
            $table->string('fr_option1', 255);
            $table->string('fr_option2', 255);
            $table->string('fr_option3', 255);
            $table->string('fr_option4', 255);
            $table->string('ur_option1', 255);
            $table->string('ur_option2', 255);
            $table->string('ur_option3', 255);
            $table->string('ur_option4', 255);
            $table->string('hi_option1', 255);
            $table->string('hi_option2', 255);
            $table->string('hi_option3', 255);
            $table->string('hi_option4', 255);
            $table->string('id_option1', 255);
            $table->string('id_option2', 255);
            $table->string('id_option3', 255);
            $table->string('id_option4', 255);
            $table->string('ms_option1', 255);
            $table->string('ms_option2', 255);
            $table->string('ms_option3', 255);
            $table->string('ms_option4', 255);
            $table->string('tr_option1', 255);
            $table->string('tr_option2', 255);
            $table->string('tr_option3', 255);
            $table->string('tr_option4', 255);
            $table->integer('answer');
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
        Schema::dropIfExists('questions');
    }
};
