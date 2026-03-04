<?php

namespace App\Transformers;

class VideoTransformer extends TranslationTransformer
{
    /**
     * Transform Video
     * 
     * @param mixed $video Video model
     * @return array Transformed video data
     */
    public function transformVideo($video): array
    {
        if (!$video) {
            return [];
        }

        $data = $this->transform($video, ['id', 'image', 'file', 'type', 'duration', 'music_album_id', 'reciter_id'], ['title']);

        // Add music album if loaded
        if ($video->relationLoaded('music_album')) {
            $data['music_album'] = $this->transformRelation($video, 'music_album', ['id'], ['title']);
        }

        // Add reciter if loaded
        if ($video->relationLoaded('reciter')) {
            $data['reciter'] = $this->transformReciter($video->reciter);
        }

        return $data;
    }

    /**
     * Transform Reciter for video context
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
     * Transform collection of videos
     * 
     * @param mixed $videos Collection of Video models
     * @return array Transformed videos
     */
    public function transformVideos($videos): array
    {
        if (!$videos || $videos->isEmpty()) {
            return [];
        }

        return $videos->map(fn($video) => $this->transformVideo($video))->all();
    }
}
