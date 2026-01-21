<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\User\Entities\User;

class GroupMember extends Model
{

    public $table = "group_members";
    protected $primaryKey = "id";
    public $timestamp = false;

    public function users()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function user_detail()
    {
        return $this->belongsTo(User::class, "user_id")->select('id', 'name', 'username', 'profile_picture');
    }

    public function group()
    {
        return $this->belongsTo("Modules\Common\Entities\Group");
    }

    public static function isMember($userid, $group_id)
    {

        $is_memeber = GroupMember::where("user_id", $userid)->where("group_id", $group_id)->count();

        if ($is_memeber > 0) {
            return 1;
        } else {
            return 0;
        }
    }
}
