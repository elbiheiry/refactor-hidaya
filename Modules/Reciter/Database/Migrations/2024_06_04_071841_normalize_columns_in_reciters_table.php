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
        Schema::table('reciters', function (Blueprint $table) {
            $table->string('search_title')->fulltext()->nullable();
            $table->text('search_description')->fulltext()->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reciters', function (Blueprint $table) {
            //
        });
    }
};
