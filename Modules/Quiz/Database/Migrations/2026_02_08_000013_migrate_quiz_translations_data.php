<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $locales = config('translatable.locales');

        $quizzes = DB::table('quizzes')->get();
        foreach ($quizzes as $quiz) {
            foreach ($locales as $locale) {
                $titleColumn = $locale . '_title';
                if (isset($quiz->$titleColumn)) {
                    DB::table('quiz_translations')->insert([
                        'quiz_id' => $quiz->id,
                        'locale' => $locale,
                        'title' => $quiz->$titleColumn,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down()
    {
        DB::table('quiz_translations')->truncate();
    }
};
