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
        Schema::create('plan_purchases', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('user_id');
            $table->integer('plan_id');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_stop');
            $table->string('transaction_id', 255);
            $table->text('receipt');
            $table->string('device_type', 20);
            $table->dateTime('payment_time');
            $table->float('payment_amount', 10);
            $table->string('currency', 20);
            $table->string('payment_status', 20);
            $table->string('device_id', 255);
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
        Schema::dropIfExists('plan_purchases');
    }
};
