<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $locales = config('translatable.locales');

        // Migrate DuaCategory data
        $categories = DB::table('dua_categories')->get();
        foreach ($categories as $category) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($category->$titleColumn) && !empty($category->$titleColumn)) {
                    DB::table('dua_category_translations')->insert([
                        'dua_category_id' => $category->id,
                        'locale' => $locale,
                        'title' => $category->$titleColumn
                    ]);
                }
            }
        }

        // Migrate DuaSubcategory data
        $subcategories = DB::table('dua_subcategories')->get();
        foreach ($subcategories as $subcategory) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                $descColumn = $locale . '_description';
                if (isset($subcategory->$titleColumn) && !empty($subcategory->$titleColumn)) {
                    DB::table('dua_subcategory_translations')->insert([
                        'dua_subcategory_id' => $subcategory->id,
                        'locale' => $locale,
                        'title' => $subcategory->$titleColumn,
                        'description' => $subcategory->$descColumn ?? ''
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('dua_category_translations')->truncate();
        DB::table('dua_subcategory_translations')->truncate();
    }
};
