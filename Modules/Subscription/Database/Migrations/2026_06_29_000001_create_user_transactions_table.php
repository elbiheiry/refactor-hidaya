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
        Schema::create('user_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->nullable();
            $table->string('reason')->nullable();
            $table->string('RequestID')->nullable();
            $table->string('channel_id')->nullable();
            $table->decimal('Price', 10, 2)->nullable();
            $table->string('ClickID')->nullable();
            $table->string('AntiFrauduniqid')->nullable();
            $table->dateTime('end_at')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_transactions');
    }
};
