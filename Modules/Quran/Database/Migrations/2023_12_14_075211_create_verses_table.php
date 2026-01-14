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
        Schema::create('verses', function (Blueprint $table) {
            $table->integer('id', true);
            $table->text('en_title')->fulltext('en_title');
            $table->text('ar_title')->fulltext('ar_title');
            $table->text('fr_title')->fulltext('fr_title');
            $table->text('ur_title')->fulltext('ur_title');
            $table->text('hi_title')->fulltext('hi_title');
            $table->text('id_title')->fulltext('id_title');
            $table->text('ms_title')->fulltext('ms_title');
            $table->text('tr_title')->fulltext('tr_title');
            $table->text('keyword');
            $table->text('description');
            $table->integer('chapter_id')->default(0);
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
        Schema::dropIfExists('verses');
    }
};
