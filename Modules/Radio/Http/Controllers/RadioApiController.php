<?php

namespace Modules\Radio\Http\Controllers;

use App\Enums\PlaylistModule;
use App\Http\Controllers\ApiController;
use App\Jobs\UploadStreamFile;
use App\Lib\AzuraRadio;

use App\Models\{ReciterChapter, ReciterVerse, Song, Stream, User};
use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Dua\Entities\DuaSubcategory;
use Modules\Radio\Entities\{Playlist, TimeSlot};
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{App, Auth, Bus, Validator};

class RadioApiController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang'])) {
            App::setLocale(getallheaders()['lang']);
        } elseif (isset(getallheaders()['Lang'])) {
            App::setLocale(getallheaders()['Lang']);
        }
        set_time_limit(0);
    }

    /**
     * Create a new radio stream
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Stream added successfully.","data":[]}'])]
    #[QueryParameter(name: 'title', type: 'string', required: true), QueryParameter(name: 'sub_title', type: 'string', required: true), QueryParameter(name: 'song_id', type: 'string', required: true, description: 'JSON array of song IDs'), QueryParameter(name: 'start_time', type: 'string', required: true), QueryParameter(name: 'end_time', type: 'string', required: true)]
    public function addStream(Request $request)
    {
        $input     = $request->all();
        $validator = Validator::make($request->all(), [
            'title'      => 'required',
            'sub_title'  => 'required',
            'song_id'    => 'required',
            'start_time' => 'required',
            'end_time'   => 'required',
        ]);

        if ($this->validate($validator)) {
            try {
                $is_stream = Stream::where('user_id', Auth::user()->id)->where('date', date('Y-m-d'))->count();
                if ($is_stream == 0) {
                    if (Auth::user()->station_id == "") {
                        $param   = ['title' => Auth::user()->name . "-" . Auth::user()->id . "-" . time()];
                        $station = AzuraRadio::createStation($param);
                        if (!empty($station) && isset($station->id)) {
                            $station_detail = AzuraRadio::getStationDetail($station->id);
                            $user           = User::where('id', Auth::user()->id)->update(['station_id' => $station->id, 'station_url' => $station_detail->listen_url]);
                        }
                    }
                    $user = User::find(Auth::user()->id);
                    if ($user->station_id != "") {
                        $stream             = new Stream;
                        $stream->title      = $request->title;
                        $stream->sub_title  = $request->sub_title;
                        $stream->date       = date('Y-m-d');
                        $stream->start_time = $request->start_time;
                        $stream->end_time   = $request->end_time;
                        $stream->user_id    = $user->id;
                        $stream->station_id = $user->station_id;
                        $stream->song_id    = $request->song_id;
                        $stream->save();

                        // Retrieve the 'song_id' array from the request input
                        $songIdArray = json_decode($stream->song_id, true);
                        $playlist = AzuraRadio::createPlaylist($user->station_id, ['title' => $user->station_id . "-" . time()]);

                        if (!empty($playlist) && isset($playlist->id)) {
                            $stream->playlist_id = $playlist->id;
                            $stream->save();
                        }
                        UploadStreamFile::dispatch($user->station_id, $songIdArray, $stream);

                        $this->status  = "true";
                        $this->message = trans('api_common.radio.add_success');
                        $this->data    = [];
                    } else {
                        $this->status  = "false";
                        $this->message = trans('api_common.radio.add_failed');
                        $this->data    = [];
                    }
                } else {
                    $this->status  = "false";
                    $this->message = trans('api_common.radio.already_added');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }

    /**
     * Get active radio streams
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Streams fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Stream Title","sub_title":"Subtitle","station_url":"url","user":{"name":"User Name"}}]}}'])]
    public function getStream(Request $request)
    {
        $input     = $request->all();
        $validator = Validator::make($request->all(), [
            // 'quiz_id' => 'required',
            // 'time_spent' => 'required',
            // 'answers' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $streams = Stream::where('date', date('Y-m-d'))->where('start_time', '<=', date('H:i'))->where('end_time', '>', date('H:i'))->with('user')->orderBY('id', 'desc')->paginate(20);
                if (isset($streams[0])) {
                    $this->status  = "true";
                    $this->message = trans('api_common.radio.get_stream');
                    $this->data    = $streams;
                } else {
                    $this->status  = "true";
                    $this->message = trans('api_common.radio.stream_notfound');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }

    /**
     * Get radio station details
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Station details fetched successfully.","data":{"id":1,"name":"Station Name","listen_url":"url"}}'])]
    #[QueryParameter(name: 'station_id', type: 'int', required: true)]
    public function getStationDetail(Request $request)
    {
        $input     = $request->all();
        $validator = Validator::make($request->all(), [
            'station_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $station_detail = AzuraRadio::getStationDetail($request->station_id);
                if (!empty($station_detail)) {
                    $this->status  = "true";
                    $this->message = trans('api_common.radio.get_station');
                    $this->data    = $station_detail;
                } else {
                    $this->status  = "false";
                    $this->message = trans('api_common.radio.station_notfound');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }

    /**
     * Get playlist songs for a timeslot
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Playlist fetched successfully.","data":[{"title":"Song Title","singer":{"title":"Singer Name"}}]}'])]
    public function getPlaylistSong(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'timeslot' => 'required',
            'channel_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();

                $playlist = Playlist::query()
                    ->where('station_id', $request->channel_id)
                    ->whereIn('day', [0, date('N')])
                    ->with('audio.audio.singer')
                    ->whereHas('audio')
                    ->where('time_slot_id', $request->timeslot == "MORNING" ? 1 : 2)
                    ->first();

                $songs = $playlist?->audio()->whereHas('audio')->orderBy('id', 'asc')->get()->map(function ($audio) use ($locale) {
                    $title = match (get_class($audio->audio)) {
                        DuaSubcategory::class, AthkarSubcategory::class, Song::class => $audio->audio->{"{$locale}_title"},
                        ReciterChapter::class => $audio->audio->chapter->{"{$locale}_title"},
                        ReciterVerse::class   => $audio->audio->verse->{"{$locale}_title"},
                        default               => null,
                    };
                    return [
                        'title'  => $title,
                        'singer' => [
                            'title' => $audio->audio->singer?->{"{$locale}_title"},
                        ],
                    ];
                });

                $this->status  = "true";
                $this->message = $songs ? __('api_common.radio.playlist_success') : __('api_common.radio.playlist_notfound');
                $this->data    = $songs;
            } catch (Exception) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = [];
            }
        }
        $this->response();
    }

    /**
     * Get currently active timeslot (MORNING or EVENING)
     *
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Active timeslot fetched successfully.","data":{"timeslot":"MORNING"}}'])]
    public function activeTimeslot(): void
    {
        $timeslot = TimeSlot::query()
            ->currentlyActive()
            ->first();

        $active_timeslot = $timeslot
            ? ($timeslot->id === 1 ? 'MORNING' : 'EVENING')
            : null;

        $this->status = true;
        $this->message = 'Success';
        $this->data = ['current_timeslot' => $active_timeslot];
        $this->response();
    }
}
