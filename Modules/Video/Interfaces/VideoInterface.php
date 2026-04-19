<?php

namespace Modules\Video\Interfaces;

interface VideoInterface
{
    // Videos
    public function getVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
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
