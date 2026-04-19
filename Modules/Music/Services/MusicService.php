<?php

namespace Modules\Music\Services;

use Modules\Music\Interfaces\MusicInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MusicService
{
    public function __construct(private MusicInterface $repository) {}

    // Albums
    public function getAlbumsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getAlbumsPaginated($limit, $start, $search, $column, $order);
    }

    public function findAlbumById(int $id)
    {
        return $this->repository->findAlbumById($id);
    }

    public function createAlbum(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('music/albums', $image);
        }
        $this->repository->createAlbum($data);
    }

    public function updateAlbum(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('music/albums', $image);
        }
        $this->repository->updateAlbum($id, $data);
    }

    public function updateAlbumStatus(int $id, int $status): void
    {
        $this->repository->updateAlbumStatus($id, $status);
    }

    public function deleteAlbum(int $id): void
    {
        $this->repository->deleteAlbum($id);
    }

    // Songs
    public function getSongsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getSongsPaginated($limit, $start, $search, $column, $order);
    }

    public function findSongById(int $id)
    {
        return $this->repository->findSongById($id);
    }

    public function createSong(array $data, ?UploadedFile $image, ?UploadedFile $audio): void
    {
        if ($image) {
            $data['image'] = Storage::put('music/songs/images', $image);
        }
        if ($audio) {
            $data['audio'] = Storage::put('music/songs/audio', $audio);
        }
        $this->repository->createSong($data);
    }

    public function updateSong(int $id, array $data, ?UploadedFile $image, ?UploadedFile $audio): void
    {
        if ($image) {
            $data['image'] = Storage::put('music/songs/images', $image);
        }
        if ($audio) {
            $data['audio'] = Storage::put('music/songs/audio', $audio);
        }
        $this->repository->updateSong($id, $data);
    }

    public function updateSongStatus(int $id, int $status): void
    {
        $this->repository->updateSongStatus($id, $status);
    }

    public function deleteSong(int $id): void
    {
        $this->repository->deleteSong($id);
    }

    // API
    public function getApiAlbums(array $filters)
    {
        return $this->repository->getApiAlbums($filters);
    }

    public function getApiSongs(int $albumId, int $userId)
    {
        return $this->repository->getApiSongs($albumId, $userId);
    }

    public function toggleSongFavourite(int $songId, int $userId): array
    {
        return $this->repository->toggleSongFavourite($songId, $userId);
    }

    public function getSongFavouriteList(int $userId)
    {
        return $this->repository->getSongFavouriteList($userId);
    }
}
