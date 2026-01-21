<?php

use Modules\Subscription\Entities\PlanPurchase;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table) {
            $table->integer('renew_plan_id')->after('plan_id')->nullable();
            $table->foreign('renew_plan_id')->references('id')->on('plans')->cascadeOnDelete();
        });

        PlanPurchase::whereDoesntHave('planInfo')->delete();

        PlanPurchase::query()
            ->whereHas('planInfo')
            ->get()
            ->each(fn($sub) => $sub->update(['renew_plan_id' => $sub->plan_id]));
    }

    public function down(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('renew_plan_id');
        });
    }
};
