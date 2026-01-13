<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateMobileScreensTable extends Migration
{
    public function up(): void
    {
        Schema::create('mobile_screens', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('destination');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_screens');
    }
}
