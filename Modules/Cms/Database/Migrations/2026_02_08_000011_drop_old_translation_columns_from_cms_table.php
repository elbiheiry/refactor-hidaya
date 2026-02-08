<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('cms', function (Blueprint $table) {
            $columns = ['ar_title', 'en_title', 'fr_title', 'ur_title', 'hi_title', 'id_title', 'ms_title', 'tr_title'];
            $existingColumns = Schema::getColumnListing('cms');
            $columnsToDrop = array_intersect($columns, $existingColumns);

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }

            // Check and drop content columns if they exist
            $contentColumns = ['ar_content', 'en_content', 'fr_content', 'ur_content', 'hi_content', 'id_content', 'ms_content', 'tr_content'];
            $contentColumnsToDrop = array_intersect($contentColumns, $existingColumns);

            if (!empty($contentColumnsToDrop)) {
                $table->dropColumn($contentColumnsToDrop);
            }
        });
    }

    public function down()
    {
        $locales = config('translatable.locales');

        Schema::table('cms', function (Blueprint $table) use ($locales) {
            foreach ($locales as $locale) {
                $table->string($locale . '_title', 255)->nullable();
                $table->text($locale . '_content')->nullable();
            }
        });
    }
};
