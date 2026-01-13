<?php

use App\Models\Chapter;
use App\Models\Reciter;
use App\Models\ReciterChapter;
use App\Models\User;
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
        Schema::table('bookmarks', function (Blueprint $table) {
            $table->bigInteger('user_id')->after('id')->default(0);
            $table->bigInteger('chapter_id')->after('user_id')->default(0);
            $table->bigInteger('verse_number')->after('chapter_id')->default(0);
            $table->bigInteger('reciter_id')->after('verse_number')->default(0);
            $table->bigInteger('reciter_chapter_id')->after('reciter_id')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookmarks', function (Blueprint $table) {
            //
        });
    }
};
