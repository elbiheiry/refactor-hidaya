<?php

namespace Modules\Radio\Interfaces;

interface RadioInterface
{
    // Stations
    public function getStationsPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findStationById(int $id);
    public function createStation(array $data): void;
    public function updateStation(int $id, array $data): void;
    public function updateStationStatus(int $id, int $status): void;
    public function deleteStation(int $id): void;

    // Channels
    public function getChannelsPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findChannelById(int $id);
    public function createChannel(array $data): void;
    public function updateChannel(int $id, array $data): void;
    public function updateChannelStatus(int $id, int $status): void;
    public function deleteChannel(int $id): void;

    // Time Slots
    public function getTimeSlotsPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findTimeSlotById(int $id);
    public function createTimeSlot(array $data): void;
    public function updateTimeSlot(int $id, array $data): void;
    public function updateTimeSlotStatus(int $id, int $status): void;
    public function deleteTimeSlot(int $id): void;

    // Playlists
    public function getPlaylistsPaginated(int $limit, int $start, string $search, string $column, string $order);
    public function findPlaylistById(int $id);
    public function createPlaylist(array $data): void;
    public function updatePlaylist(int $id, array $data): void;
    public function updatePlaylistStatus(int $id, int $status): void;
    public function deletePlaylist(int $id): void;

    // API
    public function getApiStations(array $filters);
    public function getApiChannels(int $stationId);
    public function getApiTimeslots();
    public function getApiPlaylists(int $channelId);
}
