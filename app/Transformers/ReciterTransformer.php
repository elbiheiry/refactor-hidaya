<?php

namespace App\Transformers;

class ReciterTransformer extends TranslationTransformer
{
    /**
     * Transform Reciter
     * 
     * @param mixed $reciter Reciter model
     * @return array Transformed reciter data
     */
    public function transformReciter($reciter): array
    {
        if (!$reciter) {
            return [];
        }

        $data = $this->transform($reciter, ['id', 'image', 'is_favourite'], ['title', 'description']);
        $attributes = $reciter->getAttributes();

        $data['is_following'] = (int) ($attributes['is_following_count']
            ?? $attributes['is_following']
            ?? $reciter->getAttribute('is_following')
            ?? 0);

        $data['no_of_following'] = (int) ($attributes['no_of_following_count']
            ?? $attributes['no_of_following']
            ?? $reciter->getAttribute('no_of_following')
            ?? 0);

        return $data;
    }

    /**
     * Transform collection of reciters
     * 
     * @param mixed $reciters Collection of Reciter models
     * @return array Transformed reciters
     */
    public function transformReciters($reciters): array
    {
        if (!$reciters || $reciters->isEmpty()) {
            return [];
        }

        return $reciters->map(fn($reciter) => $this->transformReciter($reciter))->all();
    }
}
