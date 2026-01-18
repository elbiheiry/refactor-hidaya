<?php

namespace Modules\Location\Entities;

use Illuminate\Database\Eloquent\Model;

class City extends Model
{
    protected $primaryKey = 'id';
    public $table = "cities";
    public $timestamps = false;

    protected $fillable = ['name', 'country_id', 'region_id', 'status'];

    public function country()
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function getModel($limit = null, $offset = null, $search = null, $orderby = null, $order = null, $role_id = null)
    {
        $q = City::select('cities.*', 'countries.name as country_name', 'regions.name as region_name')
            ->leftJoin('countries', 'countries.id', '=', 'cities.country_id')
            ->leftJoin('regions', 'regions.id', '=', 'cities.region_id');

        $orderby = $orderby ? $orderby : 'created_at';
        $order = $order ? $order : 'desc';
        if ($search && !empty($search)) {
            $q->whereRaw('LOWER(countries.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                ->orWhereRaw('LOWER(cities.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"')
                ->orWhereRaw('LOWER(regions.name) ' . 'LIKE ' . '"%' . strtolower($search) . '%"');
        }
        $response = $q->orderBy($orderby, $order);
        return $response;
    }
}
