<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use AUth;

class Group extends Model {

    public $table = "groups";
    protected $primaryKey = "id";
    public $timestamp = false;

    public function members() {
        return $this->hasMany('App\Models\GroupMember');
    }
   
    public function getImageAttribute($value) {
        return file_checker($value, 'avatar');
    }

    public function lastMessages() {
        return $this->hasOne('App\Models\Message','other_user_id')
                ->leftJoin('group_message_read_status as gm','message.id','gm.msg_id')
                ->selectRaw('message.*,FROM_BASE64(msg) as msg')
                ->where('type','GROUP')
                ->whereRaw("message.user_id=".Auth::user()->id." OR gm.group_member_id=".Auth::user()->id)
                ->orderBy('message.id','desc');
    }

}
