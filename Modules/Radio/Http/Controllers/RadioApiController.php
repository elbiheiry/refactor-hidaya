<?php

namespace Modules\Radio\Http\Controllers;

use App\Http\Controllers\ApiController;
use App\Jobs\UploadStreamFile;
use App\Lib\AzuraRadio;
use Modules\Reciter\Entities\{ReciterChapter, ReciterVerse};
use Modules\Common\Entities\Stream;
use Modules\User\Entities\User;
use Modules\Athkar\Entities\AthkarSubcategory;
use Modules\Dua\Entities\DuaSubcategory;
use Modules\Radio\Entities\{Playlist, TimeSlot};
use Modules\Radio\Services\RadioService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{App, Auth, Bus, Cache, Validator};
use Modules\Music\Entities\Song as EntitiesSong;

class RadioApiController extends ApiController
{
    public function __construct(private readonly RadioService $service)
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
     * @OA\Post(
     *     path="/api/radio/add-stream",
     *     tags={"Radio"},
     *     summary="Create new radio stream",
     *     description="Create a new radio stream with playlist for the day",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title","sub_title","song_id","start_time","end_time"},
     *             @OA\Property(property="title", type="string", example="Morning Nasheed"),
     *             @OA\Property(property="sub_title", type="string", example="Islamic Songs Collection"),
     *             @OA\Property(property="song_id", type="string", example="[1,2,3]", description="JSON array of song IDs"),
     *             @OA\Property(property="start_time", type="string", example="08:00"),
     *             @OA\Property(property="end_time", type="string", example="10:00")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Stream created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Stream added successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/radio/get-stream",
     *     tags={"Radio"},
     *     summary="Get active radio streams",
     *     description="Retrieve currently active radio streams for the current time",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Active streams retrieved"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
                // Cache per-minute window (stream list only changes at minute boundaries)
                $cacheKey = 'radio_streams:' . date('Y-m-d_H:i');
                $streams  = Cache::remember($cacheKey, 60, function () {
                    return Stream::where('date', date('Y-m-d'))
                        ->where('start_time', '<=', date('H:i'))
                        ->where('end_time', '>', date('H:i'))
                        ->with('user')
                        ->orderBy('id', 'desc')
                        ->paginate(20);
                });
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
     * @OA\Post(
     *     path="/api/radio/station-detail",
     *     tags={"Radio"},
     *     summary="Get radio station details",
     *     description="Retrieve detailed information about a specific radio station",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"station_id"},
     *             @OA\Property(property="station_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Station details retrieved"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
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
     * @OA\Post(
     *     path="/api/radio/playlist-songs",
     *     tags={"Radio"},
     *     summary="Get playlist songs",
     *     description="Retrieve songs from a playlist for a specific timeslot (MORNING/EVENING)",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"timeslot","channel_id"},
     *             @OA\Property(property="timeslot", type="string", example="MORNING", description="MORNING or EVENING"),
     *             @OA\Property(property="channel_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Playlist songs retrieved"),
     *             @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getPlaylistSong(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'timeslot' => 'required',
            'channel_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();

                $getTranslatedTitle = function ($model) use ($locale) {
                    if (!$model) {
                        return null;
                    }

                    if (method_exists($model, 'translate')) {
                        return $model->translate($locale)?->title
                            ?? $model->translate(config('app.fallback_locale'))?->title
                            ?? $model->translate('en')?->title
                            ?? null;
                    }

                    return $model->{"{$locale}_title"} ?? $model->title ?? null;
                };

                $playlist = Playlist::query()
                    ->where('station_id', $request->channel_id)
                    ->whereIn('day', [0, date('N')])
                    ->with('audio.audio.singer')
                    ->whereHas('audio')
                    ->where('time_slot_id', $request->timeslot == "MORNING" ? 1 : 2)
                    ->first();

                $songs = $playlist?->audio()->whereHas('audio')->orderBy('id', 'asc')->get()->map(function ($audio) use ($getTranslatedTitle) {
                    $title = match (get_class($audio->audio)) {
                        DuaSubcategory::class, AthkarSubcategory::class, EntitiesSong::class => $getTranslatedTitle($audio->audio),
                        ReciterChapter::class => $getTranslatedTitle($audio->audio->chapter),
                        ReciterVerse::class   => $getTranslatedTitle($audio->audio->verse),
                        default               => null,
                    };

                    return [
                        'title'  => $title,
                        'singer' => [
                            'title' => $getTranslatedTitle($audio->audio->singer),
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
     * Get currently active timeslot
     *
     * @OA\Get(
     *     path="/api/radio/active-timeslot",
     *     tags={"Radio"},
     *     summary="Get active timeslot",
     *     description="Get the currently active timeslot (MORNING or EVENING)",
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Success"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="current_timeslot", type="string", example="MORNING")
     *             )
     *         )
     *     )
     * )
     *
     * @return void
     */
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
