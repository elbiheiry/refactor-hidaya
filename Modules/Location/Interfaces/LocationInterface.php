<?php

namespace Modules\Location\Interfaces;

interface LocationInterface
{
    // Countries
    public function getAllCountries();
    public function getActiveCountriesPluck(): array;
    public function updateCountryStatus(int $id, int $status): void;
    public function getCountriesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findCountryById(int $id);
    public function createCountry(array $data): void;
    public function updateCountry(int $id, array $data): void;
    public function deleteCountry(int $id): void;

    // Regions
    public function getRegionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findRegionById(int $id);
    public function createRegion(array $data): void;
    public function updateRegion(int $id, array $data): void;
    public function updateRegionStatus(int $id, int $status): void;
    public function deleteRegion(int $id): void;
    public function getRegionsByCountry(int $countryId);

    // Cities
    public function getCitiesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order);
    public function findCityById(int $id);
    public function createCity(array $data): void;
    public function updateCity(int $id, array $data): void;
    public function updateCityStatus(int $id, int $status): void;
    public function deleteCity(int $id): void;
    public function getCitiesByRegion(int $regionId);
    public function getRegionByCountryCode(string $code);
}
