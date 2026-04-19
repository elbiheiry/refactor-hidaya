<?php

namespace Modules\Music\Interfaces;

interface MusicInterface
{
    // Albums
    public function getAlbumsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findAlbumById(int $id);
    public function createAlbum(array $data): void;
    public function updateAlbum(int $id, array $data): void;
    public function updateAlbumStatus(int $id, int $status): void;
    public function deleteAlbum(int $id): void;

    // Songs
    public function getSongsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findSongById(int $id);
    public function createSong(array $data): void;
    public function updateSong(int $id, array $data): void;
    public function updateSongStatus(int $id, int $status): void;
    public function deleteSong(int $id): void;

    // API
    public function getApiAlbums(array $filters);
    public function getApiSongs(int $albumId, int $userId);
    public function toggleSongFavourite(int $songId, int $userId): array;
    public function getSongFavouriteList(int $userId);
}
