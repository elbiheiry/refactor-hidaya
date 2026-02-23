<?php

namespace App\Transformers;

class QuranTransformer extends TranslationTransformer
{
    /**
     * Transform Chapter (Surah)
     * 
     * @param mixed $chapter Chapter model
     * @return array Transformed chapter data
     */
    public function transformChapter($chapter): array
    {
        if (!$chapter) {
            return [];
        }

        return $this->transform($chapter, ['id', 'image'], ['title']);
    }

    /**
     * Transform Verse (Ayah)
     * 
     * @param mixed $verse Verse model
     * @return array Transformed verse data
     */
    public function transformVerse($verse): array
    {
        if (!$verse) {
            return [];
        }

        $data = $this->transform($verse, ['id', 'verse_number', 'chapter_id', 'reciter_id'], ['text', 'translation']);

        // Add chapter if loaded
        if ($verse->relationLoaded('chapter')) {
            $data['chapter'] = $this->transformRelation($verse, 'chapter', ['id'], ['title']);
        }

        // Add reciter if loaded
        if ($verse->relationLoaded('reciter')) {
            $data['reciter'] = $this->transformReciter($verse->reciter);
        }

        return $data;
    }

    /**
     * Transform Reciter
     * 
     * @param mixed $reciter Reciter model
     * @return array|null Transformed reciter data
     */
    public function transformReciter($reciter): ?array
    {
        if (!$reciter) {
            return null;
        }

        return $this->transform($reciter, ['id', 'image', 'is_favourite'], ['title', 'description']);
    }

    /**
     * Transform collection of chapters
     * 
     * @param mixed $chapters Collection of Chapter models
     * @return array Transformed chapters
     */
    public function transformChapters($chapters): array
    {
        if (!$chapters || $chapters->isEmpty()) {
            return [];
        }

        return $chapters->map(fn($chapter) => $this->transformChapter($chapter))->all();
    }

    /**
     * Transform collection of verses
     * 
     * @param mixed $verses Collection of Verse models
     * @return array Transformed verses
     */
    public function transformVerses($verses): array
    {
        if (!$verses || $verses->isEmpty()) {
            return [];
        }

        return $verses->map(fn($verse) => $this->transformVerse($verse))->all();
    }
}
