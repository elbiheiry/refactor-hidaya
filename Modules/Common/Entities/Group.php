<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth as FacadesAuth;

class Group extends Model
{

    public $table = "groups";
    protected $primaryKey = "id";
    public $timestamp = false;

    public function members()
    {
        return $this->hasMany('Modules\Common\Entities\\GroupMember');
    }

    public function getImageAttribute($value)
    {
        return file_checker($value, 'avatar');
    }

    public function lastMessages()
    {
        return $this->hasOne('Modules\Common\Entities\\Message', 'other_user_id')
            ->leftJoin('group_message_read_status as gm', 'message.id', 'gm.msg_id')
            ->selectRaw('message.*,FROM_BASE64(msg) as msg')
            ->where('type', 'GROUP')
            ->whereRaw("message.user_id=" . FacadesAuth::user()->id . " OR gm.group_member_id=" . FacadesAuth::user()->id)
            ->orderBy('message.id', 'desc');
    }
}
