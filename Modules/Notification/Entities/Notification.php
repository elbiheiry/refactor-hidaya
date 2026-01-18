<?php

namespace Modules\Notification\Entities;

use Illuminate\Database\Eloquent\Model;
use Modules\Notification\Lib\PushNotification;

class Notification extends Model
{

    protected $primaryKey = 'id';
    public $table = "notifications";

    public static function sendNotification($user_id, $sender_id = '', $type = '', $title = '', $message = '', $data = '')
    {
        $users = is_array($user_id) ? $user_id : explode(',', $user_id);
        foreach ($users as $user) {
            $notification = new Notification();
            $notification->user_id = $user;
            $notification->sender_id = $sender_id;
            $notification->type = $type;
            $notification->title = $title;
            $notification->message = $message;
            $notification->data = $data;
            $notification->save();
        }
        //send push notification

        $message = ['title' => $title, 'description' => $message];
        PushNotification::NotifyAll($users, $message, $data, $type);
    }

    /*public static function getNotifications() {
        $q = Notification::select('notifications.*')
                        ->leftJoin('users', 'users.id', '=', 'notifications.sender_id');
        return $q;
    }
    
    public function getProfilePictureAttribute($value) {
        return file_checker($value, 'avatar');
    }*/
}
