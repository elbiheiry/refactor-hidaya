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
        Schema::create('user_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('log_ip', 50);
            $table->unsignedInteger('user_id')->index('user_logs_user_id_foreign');
            $table->string('log_source', 10)->default('Other')->comment('\'Web, iPhone, Android, Postmen, Other\'');
            $table->text('log_activity');
            $table->string('created_at', 40)->default('');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_logs');
    }
};
