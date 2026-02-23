<?php

namespace Modules\Music\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Transformers\MusicTransformer;
use Illuminate\Http\Request;
use Modules\Music\Entities\{MusicAlbum, Song, SongFavourite};
use Illuminate\Support\Facades\{App, Auth, DB, Validator};
use Modules\AlbumBanner\Entities\AlbumBanner as EntitiesAlbumBanner;

class MusicAlbumController extends ApiController
{
    public function __construct()
    {
        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * Get list of music albums (Anasheed)
     *
     * @OA\Post(
     *     path="/api/music-album",
     *     tags={"Music"},
     *     summary="Get music albums",
     *     description="Retrieve paginated list of music albums (Anasheed) with song counts",
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="for_kids", type="integer", example=0, description="Filter for kids content (0 or 1)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Music albums retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function getMusicAlbum(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,image";
                $for_kids = isset($input['for_kids']) ? $input['for_kids'] : 0;
                $anasheeds = MusicAlbum::selectRaw($select_fields)->where('status', 1)->where('for_kids', $for_kids)->has('songs')->withCount('favorite', 'songs')->orderBy('id', 'asc')->paginate(20);
                if (isset($anasheeds[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.music_album.success');
                    $this->data = $anasheeds;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.music_album.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    /**
     * Get songs from a music album
     *
     * @OA\Post(
     *     path="/api/songs",
     *     tags={"Music"},
     *     summary="Get songs from album",
     *     description="Retrieve songs from a specific music album or by reciter",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="music_album_id", type="integer", example=1),
     *             @OA\Property(property="reciter_id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Songs retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function songs(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            // 'music_album_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->music_album_id) {
                    $music_album_id = $request->music_album_id;
                } else {
                    $music_album_id = 0;
                }
                if ($request->reciter_id) {
                    $reciter_id = $request->reciter_id;
                } else {
                    $reciter_id = 0;
                }
                $data = Song::select('songs.id', 'image', 'file', 'type', 'music_album_id', 'reciter_id', DB::raw('IFNULL(song_durations.duration,0) as duration'))
                    ->leftJoin('song_durations', 'songs.id', DB::raw('song_durations.song_id AND song_durations.user_id= "' . $user->id . '"'))
                    ->where(['status' => 1])
                    ->when($music_album_id, function ($q) use ($music_album_id) {
                        return $q->where('music_album_id', $music_album_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        return $q->where('reciter_id', $reciter_id);
                    })
                    ->with(['translations', 'music_album' => function ($query) {
                        $query->select(['id'])->with('translations');
                    }, 'singer' => function ($query) {
                        $query->select(['id', 'image', 'is_favourite'])->with('translations');
                    }])
                    ->orderBy('songs.id', 'desc')->groupBy('songs.id')
                    ->get();

                $transformer = new MusicTransformer();
                $similar_music_albums = $this->getSimilarMusicAlbums($request->music_album_id);

                if (isset($data[0])) {
                    // Transform songs collection
                    $data = $data->map(function ($song) use ($transformer) {
                        return $transformer->transformSong($song);
                    });

                    $this->status = "true";
                    $this->message = trans('api_common.songs.success');
                    $this->data['data'] = $data;
                    $this->data['similar_music_albums'] = $similar_music_albums ?? [];
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.songs.not_found');
                    $this->data = [];
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = $ex->getMessage() . $ex->getLine();
            }
        }
        $this->response();
    }

    /**
     * Get similar music albums based on reciters
     *
     * @param int $music_album_id
     * @return mixed
     */
    public function getSimilarMusicAlbums($music_album_id)
    {
        $reciter_ids = Song::selectRaw('distinct(reciter_id)')->where('music_album_id', $music_album_id)->pluck('reciter_id')->toArray();
        $music_album_ids = Song::selectRaw('distinct(music_album_id)')->whereIn(
            'reciter_id',
            $reciter_ids
        )->where('music_album_id', '!=', $music_album_id)->pluck('music_album_id')->toArray();
        $locale = App::getLocale();
        $select_fields = "id," . $locale . "_title as title,image";
        return  $music_albums = MusicAlbum::selectRaw($select_fields)->whereIn('id', $music_album_ids)->orderBy('id', 'asc')->get();
    }

    /**
     * Mark/unmark song as favourite
     *
     * @OA\Post(
     *     path="/api/song-favourite",
     *     tags={"Music"},
     *     summary="Toggle song favourite",
     *     description="Mark or unmark a song or entire album as favourite",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="integer", example=1, description="1 to favorite, 0 to unfavorite"),
     *             @OA\Property(property="music_album_id", type="integer", example=1, description="Album ID to favorite all songs"),
     *             @OA\Property(property="song_id", type="integer", example=5, description="Specific song ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Song marked as favourite")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function song_favourite(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'status' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if (isset($request->music_album_id) && $request->music_album_id != "") {
                    if ($request->status == 1) {
                        $songs = Song::select('id')->where('music_album_id', $request->music_album_id)->get();
                        if (count($songs) > 0) {
                            foreach ($songs as $song) {
                                $song_favourite = SongFavourite::where(['user_id' => $user_id, 'song_id' => $song->id])->first();
                                if (empty($song_favourite)) {
                                    $song_favourite = new SongFavourite;
                                    $song_favourite->user_id = $user_id;
                                    $song_favourite->music_album_id = $request->music_album_id;
                                    $song_favourite->song_id = $song->id;
                                    $song_favourite->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.songs.favourite');
                        $this->data = [];
                    } else {
                        SongFavourite::where(['user_id' => $user_id, 'music_album_id' => $request->music_album_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.songs.unfavourite');
                        $this->data = [];
                    }
                } else {
                    if ($request->status == 1) {
                        $song_favourite = SongFavourite::where(['user_id' => $user_id, 'song_id' => $request->song_id])->first();
                        if (empty($song_favourite)) {
                            $song = Song::where('id', $request->song_id)->first();
                            $song_favourite = new SongFavourite;
                            $song_favourite->user_id = $user_id;
                            $song_favourite->music_album_id = $song->music_album_id;
                            $song_favourite->song_id = $request->song_id;
                            $song_favourite->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.songs.favourite');
                        $this->data = [];
                    } else {
                        $song_favourite = SongFavourite::where(['user_id' => $user_id, 'song_id' => $request->song_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.songs.unfavourite');
                        $this->data = [];
                    }
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get list of favourite songs grouped by album
     *
     * @param Request $request
     * @return void
     */
    public function song_favourite_list(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $transformer = new MusicTransformer();

            $albums = SongFavourite::distinct('music_album_id')
                ->where('user_id', $user_id)
                ->with('album.translations')
                ->paginate(10);
            if (isset($albums[0])) {
                foreach ($albums as $album) {
                    $songs = SongFavourite::where('user_id', $user_id)
                        ->where('music_album_id', $album->music_album_id)
                        ->with([
                            'song' => fn($q) => $q->select(['id', 'image', 'file', 'type', 'duration', 'music_album_id', 'reciter_id'])->with('translations'),
                            'song.music_album' => fn($q) => $q->select(['id'])->with('translations'),
                            'song.singer' => fn($q) => $q->select(['id', 'image', 'is_favourite'])->with('translations')
                        ])
                        ->get();

                    // Transform songs
                    $album->songs = $songs->map(fn($favourite) => $transformer->transformSong($favourite->song));
                }
                $this->status = "true";
                $this->message = trans('api_common.songs.favourite_list_success');
                $this->data = $albums;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.songs.favourite_list_fail');
                $this->data = [];
            }
            /*$locale = App::getLocale();
                $select_field = "id,".$locale."_title as title,image,file,type,duration,music_album_id,reciter_id";
                $select_fields = "id,".$locale."_title as title";
                $select_fields_reciter = "id,".$locale."_title as title,".$locale."_description as description,image,is_favourite";
                $songs = SongFavourite::where(['user_id'=>$user->id])
                        ->with(array('song'=>function($query1) use ($select_field) {
                            $query1->selectRaw($select_field);
                        },'song.music_album'=>function($query) use ($select_fields) {
                            $query->selectRaw($select_fields);
                        },'song.singer'=>function($query) use ($select_fields_reciter) {
                    $query->selectRaw($select_fields_reciter);
                        }))
                    ->orderBy('id','desc')
                    ->get();
                if ($songs) {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_success');
                    $this->data = $songs;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.songs.favourite_list_fail');
                    $this->data = [];
                }*/
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }

    /**
     * Get album banners for display
     *
     * @param Request $request
     * @return void
     */
    public function album_banners(Request $request)
    {
        $input = $request->all();
        try {
            $locale = App::getLocale();
            $select_fields = "id," . $locale . "_title as title";
            $data = EntitiesAlbumBanner::with(array('music_album' => function ($query) use ($select_fields) {
                $query->selectRaw($select_fields);
            }))->where('status', 1)->get();
            if (isset($data[0])) {
                $this->status = "true";
                $this->message = trans('api_common.album_banner.success');
                $this->data = $data;
            } else {
                $this->status = "false";
                $this->message = trans('api_common.album_banner.not_found');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = [];
        }
        $this->response();
    }
}
