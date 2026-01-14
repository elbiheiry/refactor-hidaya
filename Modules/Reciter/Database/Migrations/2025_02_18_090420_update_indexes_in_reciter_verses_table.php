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
        Schema::table('reciter_verses', function (Blueprint $table) {
            $table->index('verse_id');
            $table->index('chapter_id');
            $table->index('reciter_id');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reciter_verses', function (Blueprint $table) {
            //
        });
    }
};
