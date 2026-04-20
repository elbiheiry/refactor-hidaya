<?php

namespace Modules\Common\Interfaces;

interface CommonInterface
{
    // Admin — Kids Videos
    public function getKidsVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findKidsVideoById(int $id);
    public function createKidsVideo(array $data);
    public function updateKidsVideo(int $id, array $data): void;
    public function updateKidsVideoStatus(int $id, int $status);
    public function deleteKidsVideo(int $id): void;

    // Admin — Settings
    public function getSettings(): array;
    public function updateSettings(array $data): void;

    // Admin — Contacts
    public function getContactsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findContactById(int $id);
    public function deleteContact(int $id): void;

    // Admin — Mobile Screens
    public function getMobileScreensPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findMobileScreenById(int $id);
    public function createMobileScreen(array $data): void;
    public function updateMobileScreen(int $id, array $data): void;
    public function deleteMobileScreen(int $id): void;

    // API — Common
    public function getPage(string $slug);
    public function getFaq(string $lang);
    public function getSettings_api(): array;
    public function getVideos(array $filters, int $userId);
    public function getReciters(array $filters, int $userId);

    // API — Groups
    public function createGroup(array $data, int $userId): array;
    public function getGroupDetail(int $groupId, int $userId): array;
    public function getUserGroups(int $userId);
    public function editGroup(int $groupId, array $data, int $userId): array;
    public function addGroupMembers(int $groupId, array $members, int $userId): array;
    public function removeGroupMember(int $groupId, int $memberId, int $userId): void;
    public function deleteGroup(int $groupId, int $userId): void;
    public function leaveGroup(int $groupId, int $userId): void;
    public function muteGroup(int $groupId, int $userId, int $status): void;
}
