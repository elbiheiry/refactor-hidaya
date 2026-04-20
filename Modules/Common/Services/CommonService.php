<?php

namespace Modules\Common\Services;

use App\Lib\VIDEOSTREAM;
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

    public function createKidsVideo(array $data, ?UploadedFile $image = null, ?UploadedFile $file = null)
    {
        $data['reciter_id'] = $data['reciter_id'] ?? 0;
        $data['status'] = true;

        if ($image && in_array($image->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'], true)) {
            $data['image'] = Storage::put('songs', $image);
        }

        if ($file && in_array($file->getClientOriginalExtension(), ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'flv', 'FLV', 'MPEG-2', 'mpeg-2'], true)) {
            $data['type'] = 'video';
            $data['file'] = Storage::put('songs', $file);
        }

        return $this->repository->createKidsVideo($data);
    }

    public function updateKidsVideo(int $id, array $data, ?UploadedFile $image = null, ?UploadedFile $file = null): void
    {
        $data['reciter_id'] = $data['reciter_id'] ?? 0;

        if ($image && in_array($image->getClientOriginalExtension(), ['jpeg', 'jpg', 'JPG', 'JPEG', 'png', 'PNG', 'gif', 'GIF'], true)) {
            $data['image'] = Storage::put('songs', $image);
        }

        if ($file && in_array($file->getClientOriginalExtension(), ['mp4', 'MP4', 'mov', 'MOV', 'wmv', 'WMV', 'avi', 'AVI', 'mkv', 'MKV', 'mpeg-2', 'MPEG-2', 'flv', 'FLV'], true)) {
            $data['type'] = 'video';
            $data['file'] = Storage::put('songs', $file);

            $audio = new VIDEOSTREAM;
            $audio->load($file);
            $data['duration'] = $audio->getDuration();
        }

        $this->repository->updateKidsVideo($id, $data);
    }

    public function updateKidsVideoStatus(int $id, int $status)
    {
        return $this->repository->updateKidsVideoStatus($id, $status);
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

    public function getContactsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getContactsPaginated($limit, $start, $search, $column, $order);
    }

    public function findContactById(int $id)
    {
        return $this->repository->findContactById($id);
    }

    public function deleteContact(int $id): void
    {
        $this->repository->deleteContact($id);
    }

    public function getMobileScreensPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getMobileScreensPaginated($limit, $start, $search, $column, $order);
    }

    public function findMobileScreenById(int $id)
    {
        return $this->repository->findMobileScreenById($id);
    }

    public function createMobileScreen(array $data): void
    {
        $this->repository->createMobileScreen($data);
    }

    public function updateMobileScreen(int $id, array $data): void
    {
        $this->repository->updateMobileScreen($id, $data);
    }

    public function deleteMobileScreen(int $id): void
    {
        $this->repository->deleteMobileScreen($id);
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
