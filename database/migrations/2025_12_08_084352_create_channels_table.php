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
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->string('ar_name', 255);
            $table->string('en_name', 255);
            $table->string('fr_name', 255);
            $table->string('ur_name', 255);
            $table->string('hi_name', 255);
            $table->string('id_name', 255);
            $table->string('ms_name', 255);
            $table->string('tr_name', 255);
            $table->string('image');
            $table->string('stream_url');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
