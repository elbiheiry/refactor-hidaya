<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table) {
            $table->boolean('is_auto_renew')->default(false)->after('device_id');
        });
    }

    public function down(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table) {
            $table->dropColumn('is_auto_renew');
        });
    }
};
