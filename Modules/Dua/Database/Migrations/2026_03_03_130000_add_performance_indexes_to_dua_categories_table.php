<?php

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
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->index(['status', 'for_kids', 'id'], 'dua_categories_status_kids_id_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->dropIndex('dua_categories_status_kids_id_idx');
        });
    }
};
