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
        Schema::create('email_changes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email', 60);
            $table->rememberToken();
            $table->unsignedInteger('user_id')->index('email_changes_user_id_foreign');
            $table->enum('status', ['0', '1'])->default('0')->comment('0 - Not Verified\', 1 - Verified');
            $table->string('created_at', 40);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('email_changes');
    }
};
