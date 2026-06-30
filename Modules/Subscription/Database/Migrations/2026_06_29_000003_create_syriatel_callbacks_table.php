<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSyriatelCallbacksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('syriatel_callbacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('gsm')->nullable()->index();
            $table->string('msisdn')->nullable()->index();
            $table->string('action')->nullable();
            $table->string('service')->nullable();
            $table->string('res')->nullable();
            $table->string('transactionId')->nullable()->index();
            $table->string('voucherID')->nullable();
            $table->string('status')->nullable();
            $table->string('reason')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('syriatel_callbacks');
    }
}
