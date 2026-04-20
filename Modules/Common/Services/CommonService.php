<?php

namespace Modules\Common\Services;

use Modules\Common\Interfaces\CommonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CommonService
{
    public function __construct(private CommonInterface $repository) {}

    public function getKidsVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getKidsVideosPaginated($limit, $start, $search, $column, $order);
    }

    public function findKidsVideoById(int $id)
    {
        return $this->repository->findKidsVideoById($id);
    }

    public function createKidsVideo(array $data, ?UploadedFile $thumbnail = null): void
    {
        if ($thumbnail) {
            $data['thumbnail'] = Storage::put('kids/videos', $thumbnail);
        }
        $this->repository->createKidsVideo($data);
    }

    public function updateKidsVideo(int $id, array $data, ?UploadedFile $thumbnail = null): void
    {
        if ($thumbnail) {
            $data['thumbnail'] = Storage::put('kids/videos', $thumbnail);
        }
        $this->repository->updateKidsVideo($id, $data);
    }

    public function updateKidsVideoStatus(int $id, int $status): void
    {
        $this->repository->updateKidsVideoStatus($id, $status);
    }

    public function deleteKidsVideo(int $id): void
    {
        $this->repository->deleteKidsVideo($id);
    }

    public function getSettings(): array
    {
        return $this->repository->getSettings();
    }

    public function updateSettings(array $data): void
    {
        $this->repository->updateSettings($data);
    }

    public function getPage(string $slug)
    {
        return $this->repository->getPage($slug);
    }

    public function getFaq(string $lang)
    {
        return $this->repository->getFaq($lang);
    }

    public function getSettings_api(): array
    {
        return $this->repository->getSettings_api();
    }

    public function getVideos(array $filters, int $userId)
    {
        return $this->repository->getVideos($filters, $userId);
    }

    public function getReciters(array $filters, int $userId)
    {
        return $this->repository->getReciters($filters, $userId);
    }

    public function createGroup(array $data, int $userId): array
    {
        return $this->repository->createGroup($data, $userId);
    }

    public function getGroupDetail(int $groupId, int $userId): array
    {
        return $this->repository->getGroupDetail($groupId, $userId);
    }

    public function getUserGroups(int $userId)
    {
        return $this->repository->getUserGroups($userId);
    }

    public function editGroup(int $groupId, array $data, int $userId): array
    {
        return $this->repository->editGroup($groupId, $data, $userId);
    }

    public function addGroupMembers(int $groupId, array $members, int $userId): array
    {
        return $this->repository->addGroupMembers($groupId, $members, $userId);
    }

    public function removeGroupMember(int $groupId, int $memberId, int $userId): void
    {
        $this->repository->removeGroupMember($groupId, $memberId, $userId);
    }

    public function deleteGroup(int $groupId, int $userId): void
    {
        $this->repository->deleteGroup($groupId, $userId);
    }

    public function leaveGroup(int $groupId, int $userId): void
    {
        $this->repository->leaveGroup($groupId, $userId);
    }

    public function muteGroup(int $groupId, int $userId, int $status): void
    {
        $this->repository->muteGroup($groupId, $userId, $status);
    }
}
