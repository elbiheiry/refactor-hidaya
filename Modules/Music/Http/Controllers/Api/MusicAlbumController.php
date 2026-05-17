<?php

namespace Modules\Music\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use App\Transformers\MusicTransformer;
use Illuminate\Http\Request;
use Modules\Music\Entities\{MusicAlbum, Song, SongFavourite};
use Illuminate\Support\Facades\{App, Auth, Cache, DB, Validator};
use Modules\AlbumBanner\Entities\AlbumBanner as EntitiesAlbumBanner;

class MusicAlbumController extends ApiController
{
    private function resolveTenantId(Request $request)
    {
        $apiUser = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();

        return $request->query('tenant_id')
            ?? $request->header('X-Tenant-ID')
            ?? $request->header('tenant_id')
            ?? ($apiUser->tenant_id ?? null)
            ?? optional($request->attributes->get('tenant'))->id;
    }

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
        if ($this->validate(Validator::make($input, []))) {
            try {
                $locale   = App::getLocale();
                $for_kids = $input['for_kids'] ?? 0;
                $page     = (int) ($input['page'] ?? 1);
                $apiUser  = $request->user('api') ?? Auth::guard('api')->user() ?? Auth::user();
                $userId   = (int) ($apiUser->id ?? 0);
                $tenantId = $this->resolveTenantId($request);
                $cacheKey = "music_albums:{$locale}:{$for_kids}:{$page}:tenant:" . ($tenantId ?? 'all') . ":{$userId}";

                $anasheeds = Cache::remember($cacheKey, now()->addHours(4), function () use ($locale, $for_kids, $page, $tenantId, $userId) {
                    $this->forceEmptyDataAsObject();
                    $songsQ = DB::table('songs')
                        ->selectRaw('music_album_id, COUNT(*) as songs_count')
                        ->where('status', 1);

                    if ($tenantId) {
                        $songsQ->where('tenant_id', $tenantId);
                    }

                    $songsQ->groupBy('music_album_id');

                    // Pre-aggregated favourite count (replaces withCount('favorite') correlated subquery)
                    $favQ = DB::table('song_favourites')
                        ->selectRaw('music_album_id, COUNT(*) as favorite_count')
                        ->where('user_id', $userId)
                        ->groupBy('music_album_id');

                    $results = DB::table('music_album')
                        // INNER JOIN filters out albums with no songs (replaces ->has('songs'))
                        ->joinSub($songsQ, 'sc', fn($j) => $j->on('sc.music_album_id', '=', 'music_album.id'))
                        ->leftJoinSub($favQ, 'fc', fn($j) => $j->on('fc.music_album_id', '=', 'music_album.id'))
                        ->leftJoin('music_album_translations as mat', function ($j) use ($locale) {
                            $j->on('mat.music_album_id', '=', 'music_album.id')
                                ->where('mat.locale', '=', $locale);
                        })
                        ->selectRaw("music_album.id, mat.title as title, music_album.image,
                            COALESCE(sc.songs_count, 0) as songs_count,
                            COALESCE(fc.favorite_count, 0) as favorite_count")
                        ->where('music_album.status', 1)
                        ->where('music_album.for_kids', $for_kids)
                        ->when($tenantId, function ($query) use ($tenantId) {
                            return $query->where('music_album.tenant_id', $tenantId);
                        })
                        ->orderBy('music_album.id', 'asc')
                        ->simplePaginate(20, ['*'], 'page', $page);

                    // Apply image accessor
                    $results->getCollection()->transform(function ($row) {
                        $row->image = file_checker($row->image, 'avatar');
                        return $row;
                    });

                    return $results;
                });

                if (isset($anasheeds[0])) {
                    $this->status  = "true";
                    $this->message = trans('api_common.music_album.success');
                    $this->data    = $anasheeds;
                } else {
                    $this->status  = "true";
                    $this->message = trans('api_common.music_album.not_found');
                    $this->data    = [];
                }
            } catch (\Exception $ex) {
                $this->status  = "false";
                $this->message = trans('api_common.somewrong');
                $this->data    = $ex->getMessage() . $ex->getLine();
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
        $this->forceEmptyDataAsObject();
        $user = Auth::user();
        $userId = $user->id ?? 0;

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
                    ->leftJoin('song_durations', function ($join) use ($userId) {
                        $join->on('songs.id', '=', 'song_durations.song_id')
                            ->where('song_durations.user_id', '=', $userId);
                    })
                    ->leftJoinSub(
                        DB::table('song_favourites')
                            ->select('song_id')
                            ->where('user_id', $userId)
                            ->groupBy('song_id'),
                        'song_favourites',
                        fn($join) => $join->on('songs.id', '=', 'song_favourites.song_id')
                    )
                    ->addSelect(DB::raw('IF(song_favourites.song_id IS NULL, 0, 1) as is_favourite'))
                    ->where(['status' => 1])
                    ->when($music_album_id, function ($q) use ($music_album_id) {
                        return $q->where('music_album_id', $music_album_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        return $q->where('reciter_id', $reciter_id);
                    })
                    ->with(['translations', 'music_album' => function ($query) {
                        $query->select(['id']);
                    }, 'singer' => function ($query) {
                        $query->select(['id', 'image', 'is_favourite']);
                    }])
                    ->orderBy('songs.id', 'desc')->groupBy('songs.id')
                    ->get();

                $transformer = new MusicTransformer();
                $similar_music_albums = $music_album_id ? $this->getSimilarMusicAlbums($music_album_id) : collect();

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
                    $this->status = "true";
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
        if (!$music_album_id) {
            return collect();
        }

        $reciter_ids = Song::selectRaw('distinct(reciter_id)')->where('music_album_id', $music_album_id)->pluck('reciter_id')->toArray();
        if (empty($reciter_ids)) {
            return collect();
        }

        $music_album_ids = Song::selectRaw('distinct(music_album_id)')->whereIn(
            'reciter_id',
            $reciter_ids
        )->where('music_album_id', '!=', $music_album_id)->pluck('music_album_id')->toArray();
        if (empty($music_album_ids)) {
            return collect();
        }

        $locale = App::getLocale();
        return MusicAlbum::select('music_album.id', 'music_album_translations.title', 'music_album.image')
            ->join('music_album_translations', function ($j) use ($locale) {
                $j->on('music_album_translations.music_album_id', '=', 'music_album.id')
                    ->where('music_album_translations.locale', '=', $locale);
            })
            ->whereIn('music_album.id', $music_album_ids)
            ->orderBy('music_album.id', 'asc')
            ->get();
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
        $user_id = Auth::user()->id;
        $this->forceEmptyDataAsObject();
        try {
            $transformer = new MusicTransformer();
            $locale      = App::getLocale();
            $perPage     = 10;
            $page        = (int) ($request->input('page', 1));

            // 1. Get all distinct album IDs for this user (one query)
            $allAlbumIds = SongFavourite::where('user_id', $user_id)
                ->distinct()
                ->pluck('music_album_id');

            $total = $allAlbumIds->count();

            if ($total === 0) {
                $this->status  = "true";
                $this->message = trans('api_common.songs.favourite_list_fail');
                $this->data    = [];
                $this->response();
                return;
            }

            // 2. Slice album IDs for current page in PHP
            $pageAlbumIds = $allAlbumIds->slice(($page - 1) * $perPage, $perPage)->values();

            // 3. Batch-load album data with translations (1 query)
            $albumsMap = MusicAlbum::with('translations')
                ->whereIn('id', $pageAlbumIds)
                ->get()
                ->keyBy('id');

            // 4. Batch-load ALL favourite songs for these albums with all relations (1 query)
            $allFavourites = SongFavourite::where('user_id', $user_id)
                ->whereIn('music_album_id', $pageAlbumIds)
                ->with([
                    'song'             => fn($q) => $q->select(['id', 'image', 'file', 'type', 'duration', 'music_album_id', 'reciter_id']),
                    'song.translations',
                    'song.music_album' => fn($q) => $q->select(['id']),
                    'song.singer'      => fn($q) => $q->select(['id', 'image', 'is_favourite']),
                    'song.singer.translations',
                ])
                ->get()
                ->groupBy('music_album_id');

            // 5. Assemble output in PHP — zero extra queries
            $result = $pageAlbumIds->map(function ($albumId) use ($albumsMap, $allFavourites, $transformer, $locale) {
                $album = $albumsMap->get($albumId);
                if (!$album) return null;

                $translation = $album->translations->firstWhere('locale', $locale);
                $songRows    = $allFavourites->get($albumId, collect());

                return [
                    'id'    => $album->id,
                    'title' => $translation->title ?? null,
                    'image' => file_checker($album->image, 'avatar'),
                    'songs' => $songRows->map(fn($fav) => $transformer->transformSong($fav->song))->values()->all(),
                ];
            })->filter()->values();

            $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $result,
                $total,
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );

            $this->status  = "true";
            $this->message = trans('api_common.songs.favourite_list_success');
            $this->data    = $paginated;
        } catch (\Exception $ex) {
            $this->status  = "false";
            $this->message = trans('api_common.somewrong');
            $this->data    = $ex->getMessage() . $ex->getLine();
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
        try {
            $locale   = App::getLocale();
            $cacheKey = "album_banners:{$locale}";

            $data = Cache::remember($cacheKey, now()->addHours(4), function () use ($locale) {
                return EntitiesAlbumBanner::with(['music_album' => function ($query) use ($locale) {
                    $query->select('music_album.id', 'music_album_translations.title')
                        ->join('music_album_translations', function ($j) use ($locale) {
                            $j->on('music_album_translations.music_album_id', '=', 'music_album.id')
                                ->where('music_album_translations.locale', '=', $locale);
                        });
                }])->where('status', 1)->get();
            });

            if (isset($data[0])) {
                $this->status  = "true";
                $this->message = trans('api_common.album_banner.success');
                $this->data    = $data;
            } else {
                $this->status  = "false";
                $this->message = trans('api_common.album_banner.not_found');
                $this->data    = [];
            }
        } catch (\Exception $ex) {
            $this->status  = "false";
            $this->message = trans('api_common.somewrong');
            $this->data    = [];
        }
        $this->response();
    }
}
