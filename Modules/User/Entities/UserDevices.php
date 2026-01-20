<?php

namespace Modules\User\Entities;

use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UserDevices extends Model
{

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'device_id',
        'device_type'
    ];
    public $timestamps = false;

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */

    public static function deviceHandle($data)
    {
        //pr($data); die;
        $userDevice = UserDevices::where(['user_id' => $data['user_id'], 'device_type' => $data['device_type'], 'device_id' => $data['device_id']])->first();
        //dd($userDevice); die;
        if ($userDevice) {
            UserDevices::where(['user_id' => $data['user_id'], 'device_type' => $data['device_type'], 'device_id' => $data['device_id']])->delete();
            self::createDevice($data);
        } else {
            self::createDevice($data);
        }
        return true;
    }

    public static function createDevice($data)
    {
        $device = UserDevices::create([
            "user_id"        =>  $data['user_id'],
            "device_type"   =>  $data['device_type'],
            "device_id"     =>  $data['device_id'],
        ]);
    }
}
