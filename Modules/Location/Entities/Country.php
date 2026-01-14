<?php

namespace Modules\Location\Entities;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $primaryKey = 'id';
    public $table = "countries";
    public $timestamps = false;

    protected $fillable = ['name', 'sortname', 'phonecode', 'status'];

    public function regions()
    {
        return $this->hasMany(Region::class, 'country_id');
    }

    public function cities()
    {
        return $this->hasMany(City::class, 'country_id');
    }
}
