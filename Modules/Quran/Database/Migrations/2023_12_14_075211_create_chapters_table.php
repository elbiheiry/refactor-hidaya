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
        Schema::create('chapters', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('ar_title', 255)->fulltext('ar_title');
            $table->string('en_title', 255)->fulltext('en_title');
            $table->string('fr_title', 255)->fulltext('fr_title');
            $table->string('ur_title', 255)->fulltext('ur_title');
            $table->string('hi_title', 255)->fulltext('hi_title');
            $table->string('id_title', 255)->fulltext('id_title');
            $table->string('ms_title', 255)->fulltext('ms_title');
            $table->string('tr_title', 255)->fulltext('tr_title');
            $table->string('image', 255);
            $table->boolean('for_kids');
            $table->boolean('status')->default(false);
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
        Schema::dropIfExists('chapters');
    }
};
