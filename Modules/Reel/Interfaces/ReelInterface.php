<?php

namespace Modules\Reel\Interfaces;

interface ReelInterface
{
    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function getCommentsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order, array $filters);
    public function findById(int $id);
    public function updateStatus(int $id, int $status): void;
    public function deleteComment(int $id): void;

    // API methods
    public function getApiReels(int $userId, ?int $page);
    public function addReel(array $data): object;
    public function deleteReel(int $id, int $userId): void;
    public function likeReel(int $reelId, int $userId): object;
    public function addComment(int $reelId, int $userId, string $comment): object;
    public function getComments(int $reelId);
    public function deleteApiComment(int $commentId, int $userId): void;
}
