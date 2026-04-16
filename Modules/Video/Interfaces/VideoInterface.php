<?php

namespace Modules\Video\Interfaces;

interface VideoInterface
{
    // Video Albums
    public function getAlbumsPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findAlbumById(int $id);
    public function createAlbum(array $data): void;
    public function updateAlbum(int $id, array $data): void;
    public function updateAlbumStatus(int $id, int $status): void;
    public function deleteAlbum(int $id): void;

    // Videos
    public function getVideosPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findVideoById(int $id);
    public function createVideo(array $data): void;
    public function updateVideo(int $id, array $data): void;
    public function updateVideoStatus(int $id, int $status): void;
    public function deleteVideo(int $id): void;

    // API
    public function getApiVideos(array $filters, int $userId);
    public function toggleFavourite(int $videoId, int $userId): array;
    public function getFavourites(int $userId);
}
