<?php

namespace Modules\Location\Repositories;

use Modules\Location\Entities\{City, Country, Region};
use Modules\Location\Interfaces\LocationInterface;

class LocationRepository implements LocationInterface
{
    public function getAllCountries()
    {
        return Country::all();
    }

    public function getActiveCountriesPluck(): array
    {
        return Country::where('status', 1)->orderBy('name', 'asc')->pluck('name', 'id')->toArray();
    }

    public function updateCountryStatus(int $id, int $status): void
    {
        $country = Country::findOrFail($id);
        $country->status = $status;
        $country->save();
    }

    public function getCountriesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        $query = Country::query();
        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }
        return $query->orderBy($column, $order)->skip($start)->take($limit);
    }

    public function findCountryById(int $id)
    {
        return Country::findOrFail($id);
    }

    public function createCountry(array $data): void
    {
        Country::create($data);
    }

    public function updateCountry(int $id, array $data): void
    {
        $country = Country::findOrFail($id);
        $country->fill($data);
        $country->save();
    }

    public function deleteCountry(int $id): void
    {
        Country::findOrFail($id)->delete();
    }

    public function getRegionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new Region())->getModel($limit, $start, $search, $column, $order);
    }

    public function findRegionById(int $id)
    {
        return Region::findOrFail($id);
    }

    public function createRegion(array $data): void
    {
        $region = new Region();
        $region->country_id = $data['country_id'];
        $region->name = $data['name'];
        $region->status = 1;
        $region->save();
    }

    public function updateRegion(int $id, array $data): void
    {
        $region = Region::findOrFail($id);
        $region->country_id = $data['country_id'];
        $region->name = $data['name'];
        $region->save();
    }

    public function updateRegionStatus(int $id, int $status): void
    {
        $region = Region::findOrFail($id);
        $region->status = $status;
        $region->save();
    }

    public function deleteRegion(int $id): void
    {
        Region::findOrFail($id)->delete();
    }

    public function getRegionsByCountry(int $countryId)
    {
        return Region::where('country_id', $countryId)->where('status', 1)->orderBy('name')->get();
    }

    public function getCitiesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return (new City())->getModel($limit, $start, $search, $column, $order);
    }

    public function findCityById(int $id)
    {
        return City::findOrFail($id);
    }

    public function createCity(array $data): void
    {
        $city = new City();
        $city->country_id = $data['country_id'];
        $city->region_id = $data['region_id'];
        $city->name = $data['name'];
        $city->status = 1;
        $city->save();
    }

    public function updateCity(int $id, array $data): void
    {
        $city = City::findOrFail($id);
        $city->country_id = $data['country_id'];
        $city->region_id = $data['region_id'];
        $city->name = $data['name'];
        $city->save();
    }

    public function updateCityStatus(int $id, int $status): void
    {
        $city = City::findOrFail($id);
        $city->status = $status;
        $city->save();
    }

    public function deleteCity(int $id): void
    {
        City::findOrFail($id)->delete();
    }

    public function getCitiesByRegion(int $regionId)
    {
        return City::where('region_id', $regionId)->orderBy('name')->get();
    }

    public function getRegionByCountryCode(string $code)
    {
        $countryId = Country::where('sortname', $code)->value('id');
        return Region::where('country_id', $countryId)->orderBy('name')->get();
    }
}
