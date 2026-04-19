<?php

namespace Modules\Common\Repositories;

use Illuminate\Support\Facades\DB;
use Modules\Common\Interfaces\CommonInterface;

class CommonRepository implements CommonInterface
{
    public function getKidsVideosPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return DB::table('videos')
            ->where('is_kids', 1)
            ->when($search, fn($q) => $q->where('title', 'like', "%$search%"))
            ->orderBy($column, $order)
            ->skip($start)->take($limit);
    }

    public function findKidsVideoById(int $id)
    {
        return \Modules\Video\Entities\Video::findOrFail($id);
    }

    public function createKidsVideo(array $data): void
    {
        \Modules\Video\Entities\Video::create($data);
    }

    public function updateKidsVideo(int $id, array $data): void
    {
        $video = \Modules\Video\Entities\Video::findOrFail($id);
        $video->fill($data)->save();
    }

    public function updateKidsVideoStatus(int $id, int $status): void
    {
        $video = \Modules\Video\Entities\Video::findOrFail($id);
        $video->status = $status;
        $video->save();
    }

    public function deleteKidsVideo(int $id): void
    {
        \Modules\Video\Entities\Video::findOrFail($id)->delete();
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
