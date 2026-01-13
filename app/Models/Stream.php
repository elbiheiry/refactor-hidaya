<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Auth;
class Stream extends Model
{
    protected $guarded = [];

    public function user(){
        return $this->belongsTo('\App\Models\User','user_id')->select('id','name','profile_picture','thumb_image','station_url');
    }
}
