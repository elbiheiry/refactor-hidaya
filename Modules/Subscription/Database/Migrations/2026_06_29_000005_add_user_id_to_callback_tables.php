<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddUserIdToCallbackTables extends Migration
{
    public function up()
    {
        Schema::table('payment_callbacks', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_callbacks', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            }
        });

        Schema::table('dcb_t3_callbacks', function (Blueprint $table) {
            if (!Schema::hasColumn('dcb_t3_callbacks', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            }
        });

        Schema::table('syriatel_callbacks', function (Blueprint $table) {
            if (!Schema::hasColumn('syriatel_callbacks', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            }
        });
    }

    public function down()
    {
        Schema::table('payment_callbacks', function (Blueprint $table) {
            if (Schema::hasColumn('payment_callbacks', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });

        Schema::table('dcb_t3_callbacks', function (Blueprint $table) {
            if (Schema::hasColumn('dcb_t3_callbacks', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });

        Schema::table('syriatel_callbacks', function (Blueprint $table) {
            if (Schema::hasColumn('syriatel_callbacks', 'user_id')) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            }
        });
    }
}
