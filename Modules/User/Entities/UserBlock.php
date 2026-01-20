<?php

namespace Modules\User\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth as FacadesAuth;

class UserBlock extends Model
{

    protected $fillable = ['user_id', 'other_id'];
    protected $table = 'user_block';

    public function getProfilePictureAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public static function getUsers()
    {
        $user_id = FacadesAuth::user()->id;
        $q = UserBlock::select('user_block.*')
            ->where('user_id', '=', $user_id)
            ->join('users', 'users.id', 'user_block.other_id')
            ->select('users.id', 'name', 'profile_picture', 'email', 'phone_number')
            ->selectRaw('IFNULL(username,"") as username')
            ->orderBy('users.name', 'asc');
        return $q;
    }

    public static function blockedFriends($user_id)
    {
        return UserBlock::selectRaw('(
                CASE
                     WHEN user_id = ' . $user_id . ' THEN other_id
                     WHEN other_id = ' . $user_id . ' THEN user_id
                END
             ) as user_id')->where('user_id', $user_id)->orWhere('other_id', $user_id)->pluck('user_id')->toArray();
    }

    public static function getIsBlocked($user_id, $other_id)
    {
        return UserBlock::where(function ($res) use ($user_id, $other_id) {
            $res->where('user_id', $user_id)
                ->where('other_id', $other_id);
        })
            ->orWhere(function ($res) use ($user_id, $other_id) {
                $res->where('other_id', $user_id)
                    ->where('user_id', $other_id);
            })
            ->first();
    }

    public static function is_block($userid, $otherid)
    {

        $friend = UserBlock::where(["other_id" => $userid, "user_id" =>  $otherid])->first();
        if ($friend) {

            return "1";
        } else {
            return "0";
        }
    }

    public static function is_block_byme($userid, $otherid)
    {

        $friend = UserBlock::where(["user_id" => $userid, "other_id" => $otherid])->first();
        if ($friend) {
            return "1";
        } else {
            return "0";
        }
    }
}
