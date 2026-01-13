<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Auth;
use App\Models\User;
class Country extends Model {
   
    protected $primaryKey = 'id';
    public $table = "countries";

    public $timestamps = false;
}