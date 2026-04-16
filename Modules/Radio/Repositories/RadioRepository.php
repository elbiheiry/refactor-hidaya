<?php

namespace Modules\Radio\Repositories;

use Modules\Radio\Entities\{Station, Channel, TimeSlot, Playlist};
use Modules\Radio\Interfaces\RadioInterface;

class RadioRepository implements RadioInterface
{
    public function getStationsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new Station())->getModel($limit, $start, $search, $column, $order);
    }

    public function findStationById(int $id)
    {
        return Station::findOrFail($id);
    }

    public function createStation(array $data): void
    {
        Station::create($data);
    }

    public function updateStation(int $id, array $data): void
    {
        $station = Station::findOrFail($id);
        foreach ($data as $key => $value) {
            $station->{$key} = $value;
        }
        $station->save();
    }

    public function updateStationStatus(int $id, int $status): void
    {
        $station = Station::findOrFail($id);
        $station->status = $status;
        $station->save();
    }

    public function deleteStation(int $id): void
    {
        Station::findOrFail($id)->delete();
    }

    public function getChannelsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new Channel())->getModel($limit, $start, $search, $column, $order);
    }

    public function findChannelById(int $id)
    {
        return Channel::findOrFail($id);
    }

    public function createChannel(array $data): void
    {
        Channel::create($data);
    }

    public function updateChannel(int $id, array $data): void
    {
        $channel = Channel::findOrFail($id);
        foreach ($data as $key => $value) {
            $channel->{$key} = $value;
        }
        $channel->save();
    }

    public function updateChannelStatus(int $id, int $status): void
    {
        $channel = Channel::findOrFail($id);
        $channel->status = $status;
        $channel->save();
    }

    public function deleteChannel(int $id): void
    {
        Channel::findOrFail($id)->delete();
    }

    public function getTimeSlotsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new TimeSlot())->getModel($limit, $start, $search, $column, $order);
    }

    public function findTimeSlotById(int $id)
    {
        return TimeSlot::findOrFail($id);
    }

    public function createTimeSlot(array $data): void
    {
        TimeSlot::create($data);
    }

    public function updateTimeSlot(int $id, array $data): void
    {
        $slot = TimeSlot::findOrFail($id);
        foreach ($data as $key => $value) {
            $slot->{$key} = $value;
        }
        $slot->save();
    }

    public function updateTimeSlotStatus(int $id, int $status): void
    {
        $slot = TimeSlot::findOrFail($id);
        $slot->status = $status;
        $slot->save();
    }

    public function deleteTimeSlot(int $id): void
    {
        TimeSlot::findOrFail($id)->delete();
    }

    public function getPlaylistsPaginated(int $limit, int $start, string $search, string $column, string $order)
    {
        return (new Playlist())->getModel($limit, $start, $search, $column, $order);
    }

    public function findPlaylistById(int $id)
    {
        return Playlist::findOrFail($id);
    }

    public function createPlaylist(array $data): void
    {
        Playlist::create($data);
    }

    public function updatePlaylist(int $id, array $data): void
    {
        $playlist = Playlist::findOrFail($id);
        foreach ($data as $key => $value) {
            $playlist->{$key} = $value;
        }
        $playlist->save();
    }

    public function updatePlaylistStatus(int $id, int $status): void
    {
        $playlist = Playlist::findOrFail($id);
        $playlist->status = $status;
        $playlist->save();
    }

    public function deletePlaylist(int $id): void
    {
        Playlist::findOrFail($id)->delete();
    }

    public function getApiStations(array $filters)
    {
        return Station::where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function getApiChannels(int $stationId)
    {
        return Channel::where('status', 1)->where('station_id', $stationId)->orderBy('sort', 'asc')->get();
    }

    public function getApiTimeslots()
    {
        return TimeSlot::where('status', 1)->orderBy('sort', 'asc')->get();
    }

    public function getApiPlaylists(int $channelId)
    {
        return Playlist::where('status', 1)->where('channel_id', $channelId)->orderBy('sort', 'asc')->get();
    }
}
