<?php

namespace Modules\Reel\Services;

use Modules\Notification\Entities\Notification;
use Modules\Reel\Interfaces\ReelInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReelService
{
    public function __construct(private ReelInterface $repository) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getPaginated($limit, $start, $search, $column, $order);
    }

    public function findById(int $id)
    {
        return $this->repository->findById($id);
    }

    public function getCommentsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order, array $filters)
    {
        return $this->repository->getCommentsPaginated($limit, $start, $search, $column, $order, $filters);
    }

    public function updateStatus(int $id, int $status): void
    {
        $reel = $this->repository->findById($id);
        if ($reel->watermark_added == 0) {
            $source = $reel->video;
            $video = addWaterMarkToVideo($source, 'reels/');
            if (isset($video['video']) && $video['video'] != '') {
                $reel->original_video = $source;
                $reel->video = $video['video'];
                $reel->watermark_added = 1;
            }
        }
        $reel->status = $status;
        $reel->save();
        if ($status == 1) {
            Notification::sendNotification($reel->user_id, 1, 'REEL_APPROVED', 'Reel Approval', 'Your reel approved by Administrator');
        } elseif ($status == 2) {
            Notification::sendNotification($reel->user_id, 1, 'REEL_REJECTED', 'Reel Rejection', 'Your reel rejected by Administrator');
        }
    }

    public function deleteComment(int $id): void
    {
        $this->repository->deleteComment($id);
    }

    public function getApiReels(int $userId, ?int $page = null)
    {
        return $this->repository->getApiReels($userId, $page);
    }

    public function addReel(int $userId, array $data, ?UploadedFile $video, ?UploadedFile $thumbnail): object
    {
        if ($video) {
            $data['video'] = Storage::put('reels/videos', $video);
        }
        if ($thumbnail) {
            $data['thumbnail'] = Storage::put('reels/thumbnails', $thumbnail);
        }
        $data['user_id'] = $userId;
        return $this->repository->addReel($data);
    }

    public function deleteReel(int $reelId, int $userId): void
    {
        $this->repository->deleteReel($reelId, $userId);
    }

    public function likeReel(int $reelId, int $userId): object
    {
        return $this->repository->likeReel($reelId, $userId);
    }

    public function addComment(int $reelId, int $userId, string $comment): object
    {
        return $this->repository->addComment($reelId, $userId, $comment);
    }

    public function getComments(int $reelId, int $userId)
    {
        return $this->repository->getComments($reelId, $userId);
    }

    public function deleteApiComment(int $commentId, int $userId): void
    {
        $this->repository->deleteApiComment($commentId, $userId);
    }
}
