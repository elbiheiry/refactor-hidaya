<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('channels', function (Blueprint $table) {
            $table->dropColumn([
                'ar_name',
                'en_name',
                'fr_name',
                'ur_name',
                'hi_name',
                'id_name',
                'ms_name',
                'tr_name'
            ]);
        });
    }

    public function down()
    {
        $locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'];

        Schema::table('channels', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_name', 255)->nullable();
            }
        });
    }
};
