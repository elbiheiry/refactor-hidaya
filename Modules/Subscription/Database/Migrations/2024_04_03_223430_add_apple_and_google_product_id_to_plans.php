<?php

use Modules\Subscription\Entities\Plan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('apple_product_id')->nullable()->after('status');
            $table->string('google_product_id')->nullable()->after('status');
        });

        collect([
            'Monthly' => ['apple' => 'HidayaOneMonthPremium', 'google' => 'monthly'],
            'Quarterly' => ['apple' => 'HidayaThreeMonthsPremium', 'google' => 'quarterly'],
            'Half Yearly' => ['apple' => 'HidayaSixMonthsPremium', 'google' => 'halfyear'],
            'Yearly' => ['apple' => 'HidayaTwelveMonthsPremium', 'google' => 'year'],
        ])
            ->each(fn($ids, $title) => Plan::whereEnTitle($title)->update([
                'apple_product_id' => $ids['apple'],
                'google_product_id' => $ids['google'],
            ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('apple_product_id');
            $table->dropColumn('google_product_id');
        });
    }
};
