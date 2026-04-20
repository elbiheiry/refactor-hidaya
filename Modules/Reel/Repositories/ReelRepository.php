<?php

namespace Modules\Reel\Repositories;

use Modules\Reel\Entities\{Reel, ReelComment, ReelLike};
use Modules\Reel\Interfaces\ReelInterface;
use Illuminate\Support\Facades\Auth;

class ReelRepository implements ReelInterface
{
    public function __construct(private readonly Reel $model) {}

    public function getPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->model->getModel($limit, $start, $search, $column, $order);
    }

    public function getCommentsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order, array $filters)
    {
        return ReelComment::getModel($limit, $start, $search, $column, $order, $filters);
    }

    public function findById(int $id)
    {
        return Reel::with('user')->findOrFail($id);
    }

    public function updateStatus(int $id, int $status): void
    {
        $reel = Reel::findOrFail($id);
        $reel->status = $status;
        $reel->save();
    }

    public function deleteComment(int $id): void
    {
        ReelComment::findOrFail($id)->delete();
    }

    public function getApiReels(int $userId, ?int $page)
    {
        return Reel::where('status', 1)
            ->with('user')
            ->orderBy('id', 'desc')
            ->paginate(10);
    }

    public function addReel(array $data): object
    {
        return Reel::create($data);
    }

    public function deleteReel(int $id, int $userId): void
    {
        Reel::where('id', $id)->where('user_id', $userId)->firstOrFail()->delete();
    }

    public function likeReel(int $reelId, int $userId): object
    {
        $like = ReelLike::firstOrNew(['reel_id' => $reelId, 'user_id' => $userId]);
        if ($like->exists) {
            $like->delete();
            return (object) ['liked' => false];
        }
        $like->save();
        return (object) ['liked' => true];
    }

    public function addComment(int $reelId, int $userId, string $comment): object
    {
        return ReelComment::create([
            'reel_id' => $reelId,
            'user_id' => $userId,
            'comment' => $comment,
        ]);
    }

    public function getComments(int $reelId)
    {
        return ReelComment::with('user')
            ->where('reel_id', $reelId)
            ->orderBy('id', 'desc')
            ->paginate(10);
    }

    public function deleteApiComment(int $commentId, int $userId): void
    {
        ReelComment::where('id', $commentId)->where('user_id', $userId)->firstOrFail()->delete();
    }
}
