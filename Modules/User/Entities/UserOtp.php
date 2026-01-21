<?php

namespace Modules\User\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;

class UserOtp extends Model
{
    protected $fillable = [
        'user_id',
        'otp_code'
    ];
    protected $primaryKey = 'id';
    public $table = "user_otps";
}
