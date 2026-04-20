<?php

namespace Modules\Common\Repositories;

use Modules\Common\Interfaces\CommonInterface;
use Modules\Common\Entities\Contact;
use Modules\Common\Entities\MobileScreen;
use Modules\Music\Entities\Song;

class CommonRepository implements CommonInterface
{
    public function getKidsVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Song())->getModel($limit, $start, $search, $column, $order)->forKids();
    }

    public function findKidsVideoById(int $id)
    {
        return Song::findOrFail($id);
    }

    public function createKidsVideo(array $data)
    {
        return Song::create($data);
    }

    public function updateKidsVideo(int $id, array $data): void
    {
        $video = Song::findOrFail($id);
        $video->fill($data)->save();
    }

    public function updateKidsVideoStatus(int $id, int $status)
    {
        $video = Song::findOrFail($id);
        $video->status = $status;
        $video->save();

        return $video;
    }

    public function deleteKidsVideo(int $id): void
    {
        Song::findOrFail($id)->delete();
    }

    public function getSettings(): array
    {
        return [
            'verse_in_group'   => config('constants.verse_in_group'),
            'repeate_every_verse' => config('constants.repeate_every_verse'),
        ];
    }

    public function updateSettings(array $data): void
    {
        foreach ($data as $key => $value) {
            \Illuminate\Support\Facades\DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }
    }

    public function getContactsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Contact())->getModel($limit, $start, $search, $column, $order);
    }

    public function findContactById(int $id)
    {
        return Contact::where('id', $id)->first();
    }

    public function deleteContact(int $id): void
    {
        Contact::findOrFail($id)->delete();
    }

    public function getMobileScreensPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new MobileScreen())->getModel($limit, $start, $search, $column, $order);
    }

    public function findMobileScreenById(int $id)
    {
        return MobileScreen::findOrFail($id);
    }

    public function createMobileScreen(array $data): void
    {
        MobileScreen::create($data);
    }

    public function updateMobileScreen(int $id, array $data): void
    {
        MobileScreen::findOrFail($id)->update($data);
    }

    public function deleteMobileScreen(int $id): void
    {
        MobileScreen::findOrFail($id)->delete();
    }

    public function getPage(string $slug)
    {
        return \Modules\Cms\Entities\Cms::where('slug', $slug)->first();
    }

    public function getFaq(string $lang)
    {
        return \Modules\Faq\Entities\Faq::where('status', 1)->get();
    }

    public function getSettings_api(): array
    {
        return $this->getSettings();
    }

    public function getVideos(array $filters, int $userId)
    {
        return \Modules\Video\Entities\Video::where('status', 1)->paginate(10);
    }

    public function getReciters(array $filters, int $userId)
    {
        return \Modules\Reciter\Entities\Reciter::where('status', 1)->paginate(10);
    }

    public function createGroup(array $data, int $userId): array
    {
        $group = \Modules\Common\Entities\Group::create($data);
        return $this->getGroupDetail($group->id, $userId);
    }

    public function getGroupDetail(int $groupId, int $userId): array
    {
        $group = \Modules\Common\Entities\Group::with('members.user')->withCount('members')->find($groupId);
        return $group ? $group->toArray() : [];
    }

    public function getUserGroups(int $userId)
    {
        return \Modules\Common\Entities\Group::whereHas('members', fn($q) => $q->where('user_id', $userId))
            ->orderBy('id', 'desc')->paginate(10);
    }

    public function editGroup(int $groupId, array $data, int $userId): array
    {
        $group = \Modules\Common\Entities\Group::findOrFail($groupId);
        $group->fill($data)->save();
        return $this->getGroupDetail($groupId, $userId);
    }

    public function addGroupMembers(int $groupId, array $members, int $userId): array
    {
        foreach ($members as $memberId) {
            \Modules\Common\Entities\GroupMember::firstOrCreate(['group_id' => $groupId, 'user_id' => $memberId]);
        }
        return $this->getGroupDetail($groupId, $userId);
    }

    public function removeGroupMember(int $groupId, int $memberId, int $userId): void
    {
        \Modules\Common\Entities\GroupMember::where('group_id', $groupId)->where('user_id', $memberId)->delete();
    }

    public function deleteGroup(int $groupId, int $userId): void
    {
        \Modules\Common\Entities\Group::findOrFail($groupId)->delete();
    }

    public function leaveGroup(int $groupId, int $userId): void
    {
        \Modules\Common\Entities\GroupMember::where('group_id', $groupId)->where('user_id', $userId)->delete();
    }

    public function muteGroup(int $groupId, int $userId, int $status): void
    {
        $member = \Modules\Common\Entities\GroupMember::where('group_id', $groupId)->where('user_id', $userId)->first();
        if ($member) {
            $member->is_muted = $status;
            $member->save();
        }
    }
}
