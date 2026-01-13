<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('playlist_audio', function (Blueprint $table) {
            $table->foreign(['playlist_id'])->references(['id'])->on('playlists')->onUpdate('NO ACTION')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('playlist_audio', function (Blueprint $table) {
            $table->dropForeign('playlist_audio_playlist_id_foreign');
        });
    }
};
