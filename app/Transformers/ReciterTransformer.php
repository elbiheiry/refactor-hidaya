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

        return $this->transform($reciter, ['id', 'image', 'is_favourite', 'is_following', 'no_of_following'], ['title', 'description']);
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
