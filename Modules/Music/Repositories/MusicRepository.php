<?php

namespace Modules\Music\Repositories;

use Modules\Music\Entities\{MusicAlbum, Song};
use Modules\Music\Interfaces\MusicInterface;

class MusicRepository implements MusicInterface
{
    public function getAlbumsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new MusicAlbum())->getModel($limit, $start, $search, $column, $order);
    }

    public function findAlbumById(int $id)
    {
        return MusicAlbum::findOrFail($id);
    }

    public function createAlbum(array $data): void
    {
        MusicAlbum::create($data);
    }

    public function updateAlbum(int $id, array $data): void
    {
        $album = MusicAlbum::findOrFail($id);
        foreach ($data as $key => $value) {
            $album->{$key} = $value;
        }
        $album->save();
    }

    public function updateAlbumStatus(int $id, int $status): void
    {
        $album = MusicAlbum::findOrFail($id);
        $album->status = $status;
        $album->save();
    }

    public function deleteAlbum(int $id): void
    {
        MusicAlbum::findOrFail($id)->delete();
    }

    public function getSongsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Song())->getModel($limit, $start, $search, $column, $order);
    }

    public function findSongById(int $id)
    {
        return Song::findOrFail($id);
    }

    public function createSong(array $data): void
    {
        Song::create($data);
    }

    public function updateSong(int $id, array $data): void
    {
        $song = Song::findOrFail($id);
        foreach ($data as $key => $value) {
            $song->{$key} = $value;
        }
        $song->save();
    }

    public function updateSongStatus(int $id, int $status): void
    {
        $song = Song::findOrFail($id);
        $song->status = $status;
        $song->save();
    }

    public function deleteSong(int $id): void
    {
        Song::findOrFail($id)->delete();
    }

    public function getApiAlbums(array $filters)
    {
        $query = MusicAlbum::where('status', 1);
        if (!empty($filters['search'])) {
            $query->whereHas('translations', fn($t) => $t->where('title', 'like', '%' . $filters['search'] . '%'));
        }
        return $query->orderBy('id', 'desc')->paginate(10);
    }

    public function getApiSongs(int $albumId, int $userId)
    {
        return Song::where('status', 1)
            ->where('music_album_id', $albumId)
            ->orderBy('sort', 'asc')
            ->get();
    }

    public function toggleSongFavourite(int $songId, int $userId): array
    {
        return [];
    }

    public function getSongFavouriteList(int $userId)
    {
        return collect([]);
    }
}
