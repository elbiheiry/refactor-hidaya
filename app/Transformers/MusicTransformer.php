<?php

namespace App\Transformers;

class MusicTransformer extends TranslationTransformer
{
    /**
     * Transform MusicAlbum (Anasheed)
     * 
     * @param mixed $album MusicAlbum model
     * @return array Transformed album data
     */
    public function transformAlbum($album): array
    {
        if (!$album) {
            return [];
        }

        return array_merge(
            $this->transform($album, ['id', 'image'], ['title']),
            [
                'favorite_count' => $album->favorite_count ?? 0,
                'songs_count' => $album->songs_count ?? 0,
            ]
        );
    }

    /**
     * Transform Song
     * 
     * @param mixed $song Song model
     * @return array Transformed song data
     */
    public function transformSong($song): array
    {
        if (!$song) {
            return [];
        }

        $data = $this->transform($song, ['id', 'image', 'file', 'type', 'duration', 'music_album_id', 'reciter_id', 'is_favourite'], ['title']);

        // Add music album if loaded
        if ($song->relationLoaded('music_album')) {
            $data['music_album'] = $this->transformRelation($song, 'music_album', ['id'], ['title']);
        }

        // Add singer/reciter if loaded
        if ($song->relationLoaded('singer')) {
            $data['singer'] = $this->transformReciter($song->singer);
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
     * Transform collection of albums
     * 
     * @param mixed $albums Collection of MusicAlbum models
     * @return array Transformed albums
     */
    public function transformAlbums($albums): array
    {
        if (!$albums || $albums->isEmpty()) {
            return [];
        }

        return $albums->map(fn($album) => $this->transformAlbum($album))->all();
    }

    /**
     * Transform collection of songs
     * 
     * @param mixed $songs Collection of Song models
     * @return array Transformed songs
     */
    public function transformSongs($songs): array
    {
        if (!$songs || $songs->isEmpty()) {
            return [];
        }

        return $songs->map(fn($song) => $this->transformSong($song))->all();
    }
}
