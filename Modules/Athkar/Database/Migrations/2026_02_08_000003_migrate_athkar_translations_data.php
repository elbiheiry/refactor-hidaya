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

        // Migrate athkar_categories
        $categories = DB::table('athkar_categories')->get();
        foreach ($categories as $category) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($category->$titleColumn)) {
                    DB::table('athkar_category_translations')->insert([
                        'athkar_category_id' => $category->id,
                        'locale' => $locale,
                        'title' => $category->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Migrate athkar_subcategories
        $subcategories = DB::table('athkar_subcategories')->get();
        foreach ($subcategories as $subcategory) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                $descColumn = $locale . '_description';
                if (isset($subcategory->$titleColumn)) {
                    DB::table('athkar_subcategory_translations')->insert([
                        'athkar_subcategory_id' => $subcategory->id,
                        'locale' => $locale,
                        'title' => $subcategory->$titleColumn,
                        'description' => $subcategory->$descColumn ?? '',
                        'created_at' => now(),
                        'updated_at' => now(),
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
        DB::table('athkar_category_translations')->truncate();
        DB::table('athkar_subcategory_translations')->truncate();
    }
};
