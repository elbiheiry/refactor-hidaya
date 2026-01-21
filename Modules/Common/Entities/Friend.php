<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\UserBlock;

class Friend extends Model
{

    protected $primaryKey = 'id';
    public $table = "friends";

    public function getProfilePictureAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public static function getFriends()
    {
        $user_id = Auth::user()->id;
        //get blocked users
        $users = UserBlock::blockedFriends($user_id);
        $q = DB::table('friends as f')
            ->where('f.status', '=', 1)
            ->whereNotIn('U.id', $users)
            ->join('users as U', function () {})
            ->whereRaw(
                '(
                CASE
                     WHEN f.user_id = ' . $user_id . ' THEN f.friend_id = U.id
                     WHEN f.friend_id = ' . $user_id . ' THEN f.user_id = U.id
                END
             )'
            )
            ->select('U.id', 'profile_picture', 'email', 'phone_number', 'f.id as friendship_id')
            ->selectRaw("(SELECT COUNT(*)  from favorites where user_id=$user_id AND friend_id=U.id) as is_favorite, IFNULL ((SELECT nickname from nicknames where user_id=$user_id AND other_user_id=U.id), U.name) AS name")
            ->selectRaw('IFNULL(username,"") as username')
            ->orderBy('is_favorite', 'desc')
            ->orderBy('U.name', 'asc');
        return $q;
    }
    /*
     * 0 no request sent
     * 1 request accepted
     * 2 request sent
     * 3 request received
     */
    public static function getFriendStatus($user_id, $friend_id)
    {
        $is_requested = Friend::where(function ($result) use ($user_id, $friend_id) {
            $result->where('user_id', $user_id)
                ->where('friend_id', $friend_id);
        })
            ->orWhere(function ($result) use ($user_id, $friend_id) {
                $result->where('friend_id', $user_id)
                    ->where('user_id', $friend_id);
            })
            ->first();
        $status = '';
        if (!empty($is_requested)) {
            if ($is_requested->status == 1) {
                $status = 1;
            } elseif ($is_requested->status == 0 && $is_requested->user_id == $user_id) {
                $status = 2;
            } elseif ($is_requested->status == 0 && $is_requested->friend_id == $user_id) {
                $status = 3;
            }
        } else {
            $status = "0";
        }
        return $status;
    }

    public static function getFriendsIds($user_id = '')
    {
        //get blocked users
        $users = UserBlock::blockedFriends($user_id);
        $q = DB::table('friends as f')
            ->where('f.status', '=', 1)
            ->whereNotIn('u.id', $users)
            ->join('users as u', function () {})
            ->whereRaw(
                '(
                CASE
                     WHEN f.user_id = ' . $user_id . ' THEN f.friend_id = u.id
                     WHEN f.friend_id = ' . $user_id . ' THEN f.user_id = u.id
                END
             )'
            )
            ->pluck('u.id')->toArray();
        return $q;
    }
}
