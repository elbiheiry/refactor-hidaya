<?php

namespace Modules\Location\Entities;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $primaryKey = 'id';
    public $table = "regions";
    public $timestamps = false;

    protected $fillable = ['name', 'country_id', 'status'];

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function cities()
    {
        return $this->hasMany(City::class, 'region_id');
    }

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $role_id = null)
    {
        $q = Region::select('regions.*', 'countries.name as country_name')
            ->leftJoin('countries', 'countries.id', '=', 'regions.country_id');

        $orderby = $orderby ? $orderby : 'regions.name';
        $order = $order ? $order : 'asc';
        if ($search && !empty($search)) {
            $q->whereRaw('LOWER(countries.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                ->orWhereRaw('LOWER(regions.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
