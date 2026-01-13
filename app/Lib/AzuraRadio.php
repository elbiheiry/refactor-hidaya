<?php

namespace App\Lib;

class AzuraRadio
{
    public $live = false;

    public static function createStation($input)
    {
        return AzuraCastClient::post("/admin/stations", [
            'name' => $input['title'],
        ])->object();
    }

    public static function getStations()
    {
        return AzuraCastClient::get('stations')->object();
    }

    public static function getStationDetail($id)
    {
        return AzuraCastClient::get("station/{$id}")->object();
    }

    public static function getPlaylists($id)
    {
        return AzuraCastClient::get("station/{$id}/playlists")->object();
    }

    public static function createPlaylist($station_id, $input)
    {
        return AzuraCastClient::post("station/{$station_id}/playlists", [
            'name' => $input['title'] ?? $input['en_title'],
        ])->object();
    }

    public static function getPlaylistDetail($station_id, $id)
    {
        return AzuraCastClient::get("station/{$station_id}/playlist/{$id}")->object();
    }

    public static function updatePlaylist($station_id, $id, $input)
    {
        return AzuraCastClient::put("station/{$station_id}/playlist/{$id}", [
            'name' => $input['title'],
        ]);
    }

    public  static function emptyPlaylist($station_id, $id)
    {
        return AzuraCastClient::delete("station/{$station_id}/playlist/{$id}/empty")->object();
    }

    public static function deletePlaylist($station_id, $id)
    {
        return AzuraCastClient::delete("station/{$station_id}/playlist/{$id}")->object();
    }

    public static function setSchedule($station_id, $id, $input)
    {
        $playlist           = self::getPlaylistDetail($station_id, $id);
        $previous_schedules = [];

        $schedule_id = isset($input['schedule_id']) && !empty($input['schedule_id'])
            ? $input['schedule_id']
            : 0;

        if (count($playlist->schedule_items)) {
            foreach ($playlist->schedule_items as $item) {
                if ($schedule_id) {
                    if ($schedule_id == $item->id) {
                        $start_time = str_replace(":", "", date("H:i", strtotime($input['start_time'])));
                        $end_time = str_replace(":", "", date("H:i", strtotime($input['end_time'])));
                        $single = [];
                        $single['id'] = $schedule_id;
                        $single['start_time'] = $start_time;
                        $single['end_time'] = $end_time;
                        $single['start_date'] = $item->start_date;
                        $single['end_date'] = $item->end_date;
                        $single['days'] = $item->days;
                    } else {
                        $single = [];
                        $single['id'] = $item->id;
                        $single['start_time'] = $item->start_time;
                        $single['end_time'] = $item->end_time;
                        $single['start_date'] = $item->start_date;
                        $single['end_date'] = $item->end_date;
                        $single['days'] = $item->days;
                    }
                } else {
                    $single = [];
                    $single['id'] = $item->id;
                    $single['start_time'] = $item->start_time;
                    $single['end_time'] = $item->end_time;
                    $single['start_date'] = $item->start_date;
                    $single['end_date'] = $item->end_date;
                    $single['days'] = $item->days;
                }
                $previous_schedules[] = $single;
            }
        }

        if ($schedule_id < 1) {
            $previous_schedules[] = [
                'id'         => 0,
                'start_time' => str_replace(":", "", date("H:i", strtotime($input['start_time']))),
                'end_time'   => str_replace(":", "", date("H:i", strtotime($input['end_time']))),
            ];
        }

        return AzuraCastClient::put("/station/{$station_id}/playlist/{$id}", [
            'schedule_items' => $previous_schedules,
        ])->object();
    }

    public static function schedule($station_id, $id, $date, $start_time, $end_time)
    {
        $single = [
            'id'         => 0,
            'start_time' => str_replace(":", "", $start_time),
            'end_time'   => str_replace(":", "", $end_time),
            'start_date' => $date,
            'end_date'   => $date,
        ];

        return AzuraCastClient::put("/station/{$station_id}/playlist/{$id}", [
            'schedule_items' => [$single],
        ])->object();
    }

    public static function scheduleDay($station_id, $id, $day = '', $start_time, $end_time)
    {
        $single = [
            'id'         => 0,
            'start_time' => str_replace(":", "", $start_time),
            'end_time'   => str_replace(":", "", $end_time),
        ];

        if ($day != '') {
            $single['days'] = [$day];
        }

        return AzuraCastClient::put("/station/{$station_id}/playlist/{$id}", [
            'schedule_items' => [$single],
            'weight' => ($day == 0 ? 3 : 10),
        ])->object();
    }

    public static function getSongs($id)
    {
        return AzuraCastClient::get("station/{$id}/files")->object();
    }

    public static function getSongDetail($station_id, $song_id)
    {
        return AzuraCastClient::get("station/{$station_id}/file/{$song_id}")->object();
    }

    public static function saveSong($station_id, $input)
    {
        return AzuraCastClient::post("station/{$station_id}/files", [
            'path' => $input['path'],
            'file' => $input['file'],
        ])->object();
    }

    public static function deleteMusic($station_id, $id)
    {
        return AzuraCastClient::delete("station/{$station_id}/file/{$id}", [
            'station_id' => $station_id,
            'id'         => $id,
        ])->object();
    }

    public static function attachSong($station_id, $song_id, $input)
    {
        return AzuraCastClient::put("station/{$station_id}/file/{$song_id}", [
            'playlists' => $input['playlist'],
        ])->object();
    }

    public static function updateSong($station_id, $song_id, $input)
    {
        $fields = [
            'title'     => $input['title'],
            'genre'     => $input['genre'],
            'playlists' => $input['playlist'],
        ];

        if (isset($input['path']) && !empty($input['path'])) {
            $fields['path'] = $input['path'];
            $fields['file'] = $input['file'];
        }

        return AzuraCastClient::put("station/{$station_id}/file/{$song_id}", $fields)->object();
    }

    public static function startStation($station_id)
    {
        return AzuraCastClient::post("station/{$station_id}/restart")->object();
    }

    public static function stopStation($station_id)
    {
        return AzuraCastClient::post("station/{$station_id}/stop")->object();
    }

    public static function deleteStation($station_id)
    {
        return AzuraCastClient::delete("admin/station/{$station_id}", [
            'id' => $station_id,
        ])->object();
    }
}
