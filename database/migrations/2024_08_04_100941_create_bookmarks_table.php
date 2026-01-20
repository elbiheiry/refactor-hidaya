<?php

use App\Models\GuestLogin;
use Modules\Reciter\Entities\ReciterVerse;
use Modules\User\Entities\User;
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
        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(ReciterVerse::class)->nullable()->cascadeOnDelete();
            $table->foreignIdFor(User::class)->nullable()->cascadeOnDelete();
            $table->foreignIdFor(GuestLogin::class)->nullable()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
    }
};
