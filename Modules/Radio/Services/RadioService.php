<?php

namespace Modules\Radio\Services;

use Modules\Radio\Interfaces\RadioInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RadioService
{
    public function __construct(private RadioInterface $repository) {}

    // Stations
    public function getStationsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getStationsPaginated($limit, $start, $search, $column, $order);
    }

    public function findStationById(int $id)
    {
        return $this->repository->findStationById($id);
    }

    public function createStation(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/stations', $image);
        }
        $this->repository->createStation($data);
    }

    public function updateStation(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/stations', $image);
        }
        $this->repository->updateStation($id, $data);
    }

    public function updateStationStatus(int $id, int $status): void
    {
        $this->repository->updateStationStatus($id, $status);
    }

    public function deleteStation(int $id): void
    {
        $this->repository->deleteStation($id);
    }

    // Channels
    public function getChannelsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getChannelsPaginated($limit, $start, $search, $column, $order);
    }

    public function findChannelById(int $id)
    {
        return $this->repository->findChannelById($id);
    }

    public function createChannel(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/channels', $image);
        }
        $this->repository->createChannel($data);
    }

    public function createChannelForTenants(array $data, array $tenantIds, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/channels', $image);
        }
        foreach ($tenantIds as $tenantId) {
            $this->repository->createChannel(array_merge($data, ['tenant_id' => $tenantId]));
        }
    }

    public function updateChannel(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/channels', $image);
        }
        $this->repository->updateChannel($id, $data);
    }

    public function updateChannelStatus(int $id, int $status): void
    {
        $this->repository->updateChannelStatus($id, $status);
    }

    public function deleteChannel(int $id): void
    {
        $this->repository->deleteChannel($id);
    }

    // TimeSlots
    public function getTimeSlotsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getTimeSlotsPaginated($limit, $start, $search, $column, $order);
    }

    public function findTimeSlotById(int $id)
    {
        return $this->repository->findTimeSlotById($id);
    }

    public function createTimeSlot(array $data): void
    {
        $this->repository->createTimeSlot($data);
    }

    public function createTimeSlotForTenants(array $data, array $tenantIds): void
    {
        foreach ($tenantIds as $tenantId) {
            $this->repository->createTimeSlot(array_merge($data, ['tenant_id' => $tenantId]));
        }
    }

    public function updateTimeSlot(int $id, array $data): void
    {
        $this->repository->updateTimeSlot($id, $data);
    }

    public function deleteTimeSlot(int $id): void
    {
        $this->repository->deleteTimeSlot($id);
    }

    // Playlists
    public function getPlaylistsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return $this->repository->getPlaylistsPaginated($limit, $start, $search, $column, $order);
    }

    public function findPlaylistById(int $id)
    {
        return $this->repository->findPlaylistById($id);
    }

    public function createPlaylist(array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/playlists', $image);
        }
        $this->repository->createPlaylist($data);
    }

    public function updatePlaylist(int $id, array $data, ?UploadedFile $image): void
    {
        if ($image) {
            $data['image'] = Storage::put('radio/playlists', $image);
        }
        $this->repository->updatePlaylist($id, $data);
    }

    public function updatePlaylistStatus(int $id, int $status): void
    {
        $this->repository->updatePlaylistStatus($id, $status);
    }

    public function deletePlaylist(int $id): void
    {
        $this->repository->deletePlaylist($id);
    }

    // API
    public function getApiStations(int $userId, array $filters)
    {
        return $this->repository->getApiStations($userId, $filters);
    }

    public function getApiPlaylists(int $stationId, int $userId)
    {
        return $this->repository->getApiPlaylists($stationId, $userId);
    }
}
