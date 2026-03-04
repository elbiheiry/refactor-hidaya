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
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->index(['status', 'for_kids', 'id'], 'dua_categories_status_for_kids_id_idx');
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->index(['dua_category_id', 'status'], 'dua_subcategories_category_status_idx');
            $table->index(['status', 'dua_category_id'], 'dua_subcategories_status_category_idx');
        });

        Schema::table('dua_subcategory_favourites', function (Blueprint $table) {
            $table->index(['user_id', 'dua_category_id'], 'dua_favourites_user_category_idx');
            $table->index(['dua_category_id', 'user_id'], 'dua_favourites_category_user_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('dua_categories', function (Blueprint $table) {
            $table->dropIndex('dua_categories_status_for_kids_id_idx');
        });

        Schema::table('dua_subcategories', function (Blueprint $table) {
            $table->dropIndex('dua_subcategories_category_status_idx');
            $table->dropIndex('dua_subcategories_status_category_idx');
        });

        Schema::table('dua_subcategory_favourites', function (Blueprint $table) {
            $table->dropIndex('dua_favourites_user_category_idx');
            $table->dropIndex('dua_favourites_category_user_idx');
        });
    }
};
