<?php

namespace Modules\Video\Repositories;

use Modules\Video\Entities\Video;
use Modules\Video\Interfaces\VideoInterface;

class VideoRepository implements VideoInterface
{
    public function getVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Video())->getModel($limit, $start, $search, $column, $order);
    }

    public function findVideoById(int $id)
    {
        return Video::findOrFail($id);
    }

    public function createVideo(array $data): void
    {
        Video::create($data);
    }

    public function updateVideo(int $id, array $data): void
    {
        $video = Video::findOrFail($id);
        foreach ($data as $key => $value) {
            $video->{$key} = $value;
        }
        $video->save();
    }

    public function updateVideoStatus(int $id, int $status): void
    {
        $video = Video::findOrFail($id);
        $video->status = $status;
        $video->save();
    }

    public function deleteVideo(int $id): void
    {
        Video::findOrFail($id)->delete();
    }

    public function getApiVideos(array $filters, int $userId)
    {
        $query = Video::where('status', 1);
        if (!empty($filters['video_album_id'])) {
            $query->where('video_album_id', $filters['video_album_id']);
        }
        if (!empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->whereHas('translations', fn($t) => $t->where('title', 'like', '%' . $filters['search'] . '%'));
            });
        }
        return $query->orderBy('id', 'desc')->paginate(10);
    }

    public function toggleFavourite(int $videoId, int $userId): array
    {
        return [];
    }

    public function getFavourites(int $userId)
    {
        return collect([]);
    }
}
