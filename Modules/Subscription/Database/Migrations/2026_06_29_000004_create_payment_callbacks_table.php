<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentCallbacksTable extends Migration
{
    public function up()
    {
        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('operator')->index();
            $table->string('operator_transaction_id')->nullable()->index();
            $table->string('merchant_reference')->nullable()->index();
            $table->string('status')->nullable()->index();
            $table->decimal('amount', 14, 3)->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('msisdn', 30)->nullable()->index();
            $table->string('signature')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_callbacks');
    }
}
