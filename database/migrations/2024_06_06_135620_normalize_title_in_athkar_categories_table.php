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
        Schema::table('athkar_categories', function (Blueprint $table) {
            $table->string('search_title')->nullable()->after('ar_title')->fulltext();
            $table->string('ar_title')->fulltext()->change();
            $table->string('en_title')->fulltext()->change();
            $table->string('fr_title')->fulltext()->change();
            $table->string('ur_title')->fulltext()->change();
            $table->string('hi_title')->fulltext()->change();
            $table->string('id_title')->fulltext()->change();
            $table->string('ms_title')->fulltext()->change();
            $table->string('tr_title')->fulltext()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('athkar_categories', function (Blueprint $table) {
            //
        });
    }
};
