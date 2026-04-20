<?php

namespace Modules\Location\Services;

use Modules\Location\Interfaces\LocationInterface;

class LocationService
{
    public function __construct(private LocationInterface $repository) {}

    // Countries
    public function getAllCountries()
    {
        return $this->repository->getAllCountries();
    }

    public function getActiveCountriesPluck(): array
    {
        return $this->repository->getActiveCountriesPluck();
    }

    public function getRegionsByCountry(int $countryId)
    {
        return $this->repository->getRegionsByCountry($countryId);
    }

    public function getCountriesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getCountriesPaginated($limit, $start, $search, $column, $order);
    }

    public function findCountryById(int $id)
    {
        return $this->repository->findCountryById($id);
    }

    public function createCountry(array $data): void
    {
        $this->repository->createCountry($data);
    }

    public function updateCountry(int $id, array $data): void
    {
        $this->repository->updateCountry($id, $data);
    }

    public function updateCountryStatus(int $id, int $status): void
    {
        $this->repository->updateCountryStatus($id, $status);
    }

    public function deleteCountry(int $id): void
    {
        $this->repository->deleteCountry($id);
    }

    // Regions
    public function getRegionsPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getRegionsPaginated($limit, $start, $search, $column, $order);
    }

    public function findRegionById(int $id)
    {
        return $this->repository->findRegionById($id);
    }

    public function createRegion(array $data): void
    {
        $this->repository->createRegion($data);
    }

    public function updateRegion(int $id, array $data): void
    {
        $this->repository->updateRegion($id, $data);
    }

    public function updateRegionStatus(int $id, int $status): void
    {
        $this->repository->updateRegionStatus($id, $status);
    }

    public function deleteRegion(int $id): void
    {
        $this->repository->deleteRegion($id);
    }

    // Cities
    public function getCitiesPaginated(int $limit, int $start, ?string $search, ?string $column, ?string $order)
    {
        return $this->repository->getCitiesPaginated($limit, $start, $search, $column, $order);
    }

    public function findCityById(int $id)
    {
        return $this->repository->findCityById($id);
    }

    public function createCity(array $data): void
    {
        $this->repository->createCity($data);
    }

    public function updateCity(int $id, array $data): void
    {
        $this->repository->updateCity($id, $data);
    }

    public function updateCityStatus(int $id, int $status): void
    {
        $this->repository->updateCityStatus($id, $status);
    }

    public function deleteCity(int $id): void
    {
        $this->repository->deleteCity($id);
    }
}
