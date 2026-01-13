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
        Schema::table('chapters', function (Blueprint $table) {
            $table->index('status');
            $table->index('for_kids');
            $table->index('ar_title');
            $table->index('en_title');
            $table->index('fr_title');
            $table->index('ur_title');
            $table->index('hi_title');
            $table->index('id_title');
            $table->index('ms_title');
            $table->index('tr_title');
            // $table->index('search_title');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            //
        });
    }
};
