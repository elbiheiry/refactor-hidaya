<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('music_album', function (Blueprint $table) {
            $table->string('search_title')->nullable()->after('ar_title');
        });

        // Add fulltext index only for MySQL
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE music_album ADD FULLTEXT KEY search_title_fulltext (search_title)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('music_album', function (Blueprint $table) {
            $table->dropColumn('search_title');
        });
    }
};
