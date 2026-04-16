<?php

namespace Modules\Video\Services;

use Modules\Video\Interfaces\VideoInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VideoService
{
    public function __construct(private VideoInterface $repository) {}

    // Albums
    public function getAlbumsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getAlbumsPaginated($limit, $start, $search, $column, $order);
    }

    public function findAlbumById(int $id)
    {
        return $this->repository->findAlbumById($id);
    }

    public function createAlbum(array $data, ?UploadedFile $image): void
    {
        if ($image && in_array($image->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
            $data['image'] = Storage::put('music_album', $image);
        }
        $this->repository->createAlbum($data);
    }

    public function updateAlbum(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image && in_array($image->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'])) {
            $data['image'] = Storage::put('music_album', $image);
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

    // Videos
    public function getVideosPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getVideosPaginated($limit, $start, $search, $column, $order);
    }

    public function findVideoById(int $id)
    {
        return $this->repository->findVideoById($id);
    }

    public function createVideo(array $data, ?UploadedFile $image, ?UploadedFile $file): void
    {
        if ($image && in_array(strtolower($image->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
            $data['image'] = Storage::put('videos', $image);
        }
        if ($file && in_array(strtolower($file->getClientOriginalExtension()), ['mp4', 'mov', 'wmv', 'avi', 'mkv', 'flv', 'mpeg-2'])) {
            $data['file'] = Storage::put('videos', $file);
            $data['type'] = 'video';
        }
        $this->repository->createVideo($data);
    }

    public function updateVideo(int $id, array $data, ?UploadedFile $image, ?UploadedFile $file): void
    {
        if ($image && in_array(strtolower($image->getClientOriginalExtension()), ['jpeg', 'jpg', 'png', 'gif'])) {
            $data['image'] = Storage::put('videos', $image);
        }
        if ($file && in_array(strtolower($file->getClientOriginalExtension()), ['mp4', 'mov', 'wmv', 'avi', 'mkv', 'flv', 'mpeg-2'])) {
            $data['file'] = Storage::put('videos', $file);
            $data['type'] = 'video';
        }
        $this->repository->updateVideo($id, $data);
    }

    public function updateVideoStatus(int $id, int $status): void
    {
        $this->repository->updateVideoStatus($id, $status);
    }

    public function deleteVideo(int $id): void
    {
        $this->repository->deleteVideo($id);
    }

    // API
    public function toggleFavourite(int $videoId, int $userId): array
    {
        return $this->repository->toggleFavourite($videoId, $userId);
    }

    public function getFavourites(int $userId)
    {
        return $this->repository->getFavourites($userId);
    }
}
