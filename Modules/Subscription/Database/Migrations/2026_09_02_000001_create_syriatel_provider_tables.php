<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSyriatelProviderTables extends Migration
{
    public function up()
    {
        Schema::create('syriatel_subscribers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('gsm', 8)->unique();
            $table->boolean('is_active');
            $table->timestamps();
        });

        Schema::create('syriatel_inbound_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('messageid')->unique();
            $table->string('shortcode');
            $table->string('gsm', 8);
            $table->text('message');
            $table->string('lang', 1);
            $table->json('payload');
            $table->timestamps();
        });

        Schema::create('syriatel_charges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('transaction_id', 12)->unique();
            $table->json('response');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('syriatel_charges');
        Schema::dropIfExists('syriatel_inbound_messages');
        Schema::dropIfExists('syriatel_subscribers');
    }
}
