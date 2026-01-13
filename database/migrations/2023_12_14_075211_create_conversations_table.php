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
        Schema::create('conversations', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('other_user_id')->index('other_user_id');
            $table->string('type', 10);
            $table->integer('deleted_user_id')->default(0)->comment('-1=deleted by both users,0=not deleted by anyone,if id exist then deleted by that particular user id');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->index(['user_id', 'other_user_id'], 'user_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('conversations');
    }
};
