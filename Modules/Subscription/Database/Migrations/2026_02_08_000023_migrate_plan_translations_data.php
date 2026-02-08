<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        $plans = DB::table('plans')->get();
        foreach ($plans as $plan) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                $descColumn = $locale . '_description';
                if (isset($plan->$titleColumn)) {
                    DB::table('plan_translations')->insert([
                        'plan_id' => $plan->id,
                        'locale' => $locale,
                        'title' => $plan->$titleColumn,
                        'description' => $plan->$descColumn ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('plan_translations')->truncate();
    }
};
