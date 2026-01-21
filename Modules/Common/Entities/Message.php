<?php

namespace Modules\Common\Entities;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{

    public $table = "message";
    protected $primaryKey = "id";
    public $timestamp = false;

    public static function getLastMessage($user_id, $other_user_id)
    {
        $last_message = Message::selectRaw('*,FROM_BASE64(msg) as msg')
            ->where('type', 'SINGLE')
            ->whereRaw("(user_id=$user_id AND other_user_id=$other_user_id) OR (user_id=$other_user_id AND other_user_id=$user_id)")
            ->orderBy('message.id', 'desc')->first();
        return $last_message ? $last_message : new \stdClass();
    }
}
