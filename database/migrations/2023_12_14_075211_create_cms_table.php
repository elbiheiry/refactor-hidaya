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
        Schema::create('cms', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug', 100);
            $table->string('en_title', 250);
            $table->string('ar_title', 255);
            $table->string('fr_title', 255);
            $table->string('ur_title', 255);
            $table->string('hi_title', 255);
            $table->string('id_title', 255);
            $table->string('ms_title', 255);
            $table->string('tr_title', 255);
            $table->text('en_content');
            $table->text('ar_content');
            $table->text('fr_content');
            $table->text('ur_content');
            $table->text('hi_content');
            $table->text('id_content');
            $table->text('ms_content');
            $table->text('tr_content');
            $table->string('meta_title', 150)->nullable();
            $table->text('meta_tags')->nullable();
            $table->text('meta_description')->nullable();
            $table->enum('status', ['0', '1'])->default('1')->comment('\'0 - Inactive\',\'1 - Active\'');
            $table->string('created_at', 40);
            $table->string('updated_at', 40);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cms');
    }
};
