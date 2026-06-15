<?php

namespace Modules\Quran\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Modules\Quran\Entities\{Chapter, Verse};
use Modules\Reciter\Entities\{Reciter, ReciterVerse, ReciterVerseFavourite, ReciterChapter, ReciterChapterFavourite};
use Modules\Common\Entities\Bookmark;
use Illuminate\Support\Facades\{App, Config, DB, Auth, Cache, Log};
use Modules\Common\Entities\VerseAccuracy as EntitiesVerseAccuracy;
use Modules\Reciter\Http\Resources\ReciterVerseResource as ResourcesReciterVerseResource;
use Modules\User\Entities\User as EntitiesUser;

class ChapterController extends ApiController
{

    public $locales;
    public function __construct($locales = null)
    {
        $this->locales = $locales ?? config('translatable.locales');

        App::setLocale($this->resolveLocale());
    }

    protected function resolveLocale(?Request $request = null): string
    {
        $request = $request ?? request();

        $locale = $request->header('lang')
            ?? $request->input('lang')
            ?? App::getLocale();

        return in_array($locale, $this->locales, true)
            ? $locale
            : config('translatable.locale', config('app.locale', 'ar'));
    }

    /**
     * Get all chapters from database
     *
     * @OA\Get(
     *     path="/api/chapters",
     *     tags={"Quran"},
     *     summary="List Quran chapters",
     *     description="Retrieve paginated list of Quran chapters (Surahs) with verse count. Supports filtering by for_kids, reciter_id, and quran streaming mode.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="for_kids",
     *         in="query",
     *         description="Filter chapters suitable for kids (0 or 1)",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="reciter_id",
     *         in="query",
     *         description="Filter chapters by specific reciter ID",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="is_quran_streaming",
     *         in="query",
     *         description="Filter for quran streaming mode",
     *         required=false,
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Chapters retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function chapters(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale = $this->resolveLocale($request);
                App::setLocale($locale);

                $duas = Chapter::select('chapters.id', 'chapters.image', 'chapter_translations.title as localized_title')
                    ->join('chapter_translations', function ($join) use ($locale) {
                        $join->on('chapter_translations.chapter_id', '=', 'chapters.id')
                            ->where('chapter_translations.locale', '=', $locale);
                    })
                    ->withCount('verses')
                    ->where('chapters.status', 1);
                if (isset($input['for_kids'])) {
                    $for_kids = $input['for_kids'];

                    $duas = $duas->where('chapters.for_kids', $for_kids);
                }
                if ($request->is_quran_streaming && $request->reciter_id) {
                    $chapter_ids = ReciterChapter::selectRaw('DISTINCT(chapter_id)')->where('reciter_id', $request->reciter_id)->where('status', 1)->pluck('chapter_id')->toArray();
                    $duas = $duas->whereIn('chapters.id', $chapter_ids);
                } elseif ($request->reciter_id) {
                    $chapter_ids = ReciterVerse::selectRaw('DISTINCT(chapter_id)')->where('reciter_id', $request->reciter_id)->where('status', 1)->pluck('chapter_id')->toArray();
                    $duas = $duas->whereIn('chapters.id', $chapter_ids);
                }
                $duas = $duas->orderBy('chapters.id', 'ASC')->paginate(20);
                if (isset($duas[0])) {
                    $duas->setCollection($duas->getCollection()->map(function ($chapter) {
                        return [
                            'id' => $chapter->id,
                            'image' => $chapter->image,
                            'title' => $chapter->localized_title,
                            'verses_count' => $chapter->verses_count,
                        ];
                    }));
                    $this->status = "true";
                    $this->message = trans('api_common.chapter.success');
                    $this->data = $duas;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.chapter.not_found');
                    $this->data = [];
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
     * Get reciter chapter with verses and lyrics
     *
     * @OA\Post(
     *     path="/api/reciter_chapter",
     *     tags={"Quran"},
     *     summary="Get reciter chapters",
     *     description="Retrieve reciter chapter with verses, lyrics, lyrics timing, favourites and bookmarks information",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"chapter_id", "reciter_id"},
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter"),
     *             @OA\Property(property="reciter_id", type="integer", description="ID of the reciter"),
     *             @OA\Property(property="verse_id", type="integer", description="Optional verse ID for selecting specific verse")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Chapter retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciter_chapter(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required',
            'reciter_id' => 'required',
            // 'verse_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $user = Auth::user();
                $verse_id = $request->verse_id;
                $select_fields = "reciter_chapters.id, file,status,chapter_id, type, file_duration, " . $locale . "_lyrics as lyrics," . $locale . "_lyrics_time as lyrics_time, ar_lyrics_time, IFNULL(reciter_chapter_durations.duration,0) as duration, IFNULL(reciter_chapter_durations.cell_number,-1) as cell_number";
                $chapter = ReciterChapter::selectRaw($select_fields)
                    ->leftJoin('reciter_chapter_durations', function ($join) use ($user) {
                        $join->on('reciter_chapters.id', '=', 'reciter_chapter_durations.reciter_chapter_id')
                            ->where('reciter_chapter_durations.user_id', '=', $user->id);
                    })
                    ->with('chapter')
                    ->where('status', 1)
                    ->where('chapter_id', $request->chapter_id)
                    ->where('reciter_id', $request->reciter_id)
                    ->orderBy('reciter_chapters.id', 'desc')
                    ->first();
                $favourites = ReciterChapterFavourite::where('user_id', $user->id)
                    ->where('chapter_id', $request->chapter_id)
                    ->where('reciter_id', $request->reciter_id)
                    ->pluck('verse_number')->toArray();
                $bookmarks = Bookmark::where('user_id', $user->id)
                    ->where('chapter_id', $request->chapter_id)
                    ->where('reciter_id', $request->reciter_id)
                    ->pluck('verse_number')->toArray();

                $verse_index = 0;
                if ($request->verse_id) {
                    $verses = ReciterVerse::where('chapter_id', $request->chapter_id)->get()->map(function ($verse) {
                        return [
                            'id' => $verse->id,
                            'verse_id' => $verse->verse_id
                        ];
                    });

                    foreach ($verses as $index => $verse) {
                        if ($verse['verse_id'] == $verse_id) {
                            $verse_index  = $index;
                        }
                    }
                }

                if (!empty($chapter)) {
                    $chapter->lyrics_time = json_decode($chapter->lyrics_time);
                    $decode = json_decode($chapter->ar_lyrics_time);
                    // dd($decode);
                    foreach ($chapter->lyrics_time as $key => $item) {
                        $item->ar_verse = $decode[$key]->verse;
                        $item->selected = $decode[$verse_index] == $decode[$key] ? true : false;
                    }
                    $chapter->ar_lyrics_time = ($chapter->ar_lyrics_time);

                    $chapter->favourites = $favourites;
                    $chapter->bookmarks = $bookmarks;
                    if (in_array(-1, $favourites)) {
                        $chapter->is_chapter_favourite = 1;
                    } else {
                        $chapter->is_chapter_favourite = 0;
                    }

                    if (in_array(-1, $bookmarks)) {
                        $chapter->is_bookmark = 1;
                    } else {
                        $chapter->is_bookmark = 0;
                    }

                    $this->status = "true";
                    $this->message = trans('api_common.chapter.success');
                    $this->data = $chapter;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.chapter.not_found');
                    $this->data = new \stdClass();
                }
            } catch (\Exception $ex) {
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = new \stdClass();
            }
        }
        $this->response();
    }

    /**
     * Get reciter chapter (optimized version with safer joins)
     *
     * @OA\Get(
     *     path="/api/reciter_chapter_copy",
     *     tags={"Quran"},
     *     summary="Copy reciter chapters",
     *     description="Retrieve reciter chapter with optimized queries and safer joins. Includes verses, lyrics, lyrics timing, favourites and bookmarks.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="chapter_id",
     *         in="query",
     *         description="ID of the chapter",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="reciter_id",
     *         in="query",
     *         description="ID of the reciter",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="verse_id",
     *         in="query",
     *         description="Optional verse ID for selecting specific verse",
     *         required=false,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Chapter retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciter_chapter_copy(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'chapter_id' => 'required',
            'reciter_id' => 'required'
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $user = Auth::user();

                // Compose select fields
                $selectFields = [
                    'reciter_chapters.id',
                    'reciter_chapters.file',
                    'reciter_chapters.status',
                    'reciter_chapters.chapter_id',
                    'reciter_chapters.type',
                    'reciter_chapters.file_duration',
                    DB::raw("reciter_chapters.{$locale}_lyrics as lyrics"),
                    DB::raw("reciter_chapters.{$locale}_lyrics_time as lyrics_time"),
                    'reciter_chapters.ar_lyrics_time',
                    DB::raw("IFNULL(reciter_chapter_durations.duration,0) as duration"),
                    DB::raw("IFNULL(reciter_chapter_durations.cell_number,-1) as cell_number"),
                ];

                // Use join with closure for safer user binding
                $chapter = ReciterChapter::select($selectFields)
                    ->leftJoin('reciter_chapter_durations', function ($join) use ($user) {
                        $join->on('reciter_chapters.id', '=', 'reciter_chapter_durations.reciter_chapter_id')
                            ->where('reciter_chapter_durations.user_id', '=', $user->id);
                    })
                    ->with(['chapter' => function ($q) use ($locale) {
                        $q->select('chapters.id', 'chapter_translations.title')
                            ->join('chapter_translations', function ($j) use ($locale) {
                                $j->on('chapter_translations.chapter_id', '=', 'chapters.id')
                                    ->where('chapter_translations.locale', '=', $locale);
                            });
                    }])
                    ->where('reciter_chapters.status', 1)
                    ->where('reciter_chapters.chapter_id', $request->chapter_id)
                    ->where('reciter_chapters.reciter_id', $request->reciter_id)
                    ->orderByDesc('reciter_chapters.id')
                    ->first();

                // Favourites and bookmarks
                $favourites = ReciterChapterFavourite::where([
                    ['user_id', $user->id],
                    ['chapter_id', $request->chapter_id],
                    ['reciter_id', $request->reciter_id]
                ])->pluck('verse_number')->toArray();

                $bookmarks = Bookmark::where([
                    ['user_id', $user->id],
                    ['chapter_id', $request->chapter_id],
                    ['reciter_id', $request->reciter_id]
                ])->pluck('verse_number')->toArray();

                $verse_index = 0;
                if ($request->verse_id) {
                    $verses = ReciterVerse::where('chapter_id', $request->chapter_id)
                        ->get(['id', 'verse_id'])
                        ->map(function ($verse) {
                            return [
                                'id' => $verse->id,
                                'verse_id' => $verse->verse_id
                            ];
                        });

                    foreach ($verses as $index => $verse) {
                        if ($verse['verse_id'] == $request->verse_id) {
                            $verse_index = $index;
                            break; // No need to continue
                        }
                    }
                }

                if ($chapter) {
                    $chapter->lyrics_time = json_decode($chapter->lyrics_time);
                    $arLyricsDecode = json_decode($chapter->ar_lyrics_time);

                    foreach ($chapter->lyrics_time as $key => $item) {
                        $item->ar_verse = $arLyricsDecode[$key]->verse ?? null;
                        $item->selected = ($arLyricsDecode[$verse_index] ?? null) == ($arLyricsDecode[$key] ?? null);
                    }

                    $chapter->favourites = $favourites;
                    $chapter->bookmarks = $bookmarks;
                    $chapter->is_chapter_favourite = in_array(-1, $favourites) ? 1 : 0;
                    $chapter->is_bookmark = in_array(-1, $bookmarks) ? 1 : 0;

                    $this->status = "true";
                    $this->message = trans('api_common.chapter.success');
                    $this->data = $chapter;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.chapter.not_found');
                    $this->data = new \stdClass();
                }
            } catch (\Throwable $ex) {
                Log::error('reciter_chapter error: ' . $ex->getMessage(), ['exception' => $ex]);
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = new \stdClass();
            }
        }
        $this->response();
    }

    /**
     * Get verses with caching support
     *
     * @OA\Post(
     *     path="/api/verses",
     *     tags={"Quran"},
     *     summary="Get verses for a chapter",
     *     description="Retrieve verses for a specific chapter and reciter with caching support. Supports keyword search across multiple languages.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter"),
     *             @OA\Property(property="reciter_id", type="integer", description="ID of the reciter"),
     *             @OA\Property(property="keyword", type="string", description="Search keyword in Arabic or other languages"),
     *             @OA\Property(property="lang", type="string", description="Language code (ar, en, fr, ur, hi, id, ms, tr)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Verses retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function verses(Request $request)
    {
        try {
            $chapter_id = $request->chapter_id ?? 0;
            $reciter_id = $request->reciter_id ?? 0;
            $keyword = normalizedArabic(trim($request->keyword) ?? '');
            $lang = $request->lang ?? App::getLocale();

            // Use md5 for keyword to prevent overly long cache keys
            $hashedKeyword = md5($keyword);
            $cacheKey = "verses_{$chapter_id}_{$reciter_id}_{$lang}_{$hashedKeyword}";

            $data = Cache::remember($cacheKey, now()->addDay(), function () use ($chapter_id, $reciter_id, $keyword, $lang) {
                $query = ReciterVerse::leftJoin('verses', 'verses.id', '=', 'reciter_verses.verse_id')
                    ->leftJoin('verse_translations as ar_vt', function ($j) {
                        $j->on('ar_vt.verse_id', '=', 'reciter_verses.verse_id')
                            ->where('ar_vt.locale', '=', 'ar');
                    })
                    ->select(['reciter_verses.id', 'reciter_verses.verse_id', DB::raw('ar_vt.title as ar_title'), 'reciter_verses.ar_lyrics as lyrics', 'reciter_verses.file', 'reciter_verses.type', 'reciter_verses.chapter_id', 'reciter_verses.reciter_id', 'reciter_verses.file_duration'])
                    ->with(['chapter' => function ($q) {
                        $q->select('id');
                    }, 'reciter' => function ($q) {
                        $q->select('id', 'image', 'is_favourite');
                    }])
                    ->where('reciter_verses.status', 1)
                    ->when($keyword, function ($q) use ($keyword, $lang) {
                        $q->where(function ($q2) use ($keyword, $lang) {
                            $q2->where('verses.search_title', 'LIKE', "%$keyword%")
                                ->orWhereExists(function ($sub) use ($lang, $keyword) {
                                    $sub->select(DB::raw(1))
                                        ->from('verse_translations')
                                        ->whereColumn('verse_translations.verse_id', 'verses.id')
                                        ->where('verse_translations.locale', $lang)
                                        ->where('verse_translations.title', 'LIKE', "%$keyword%");
                                })
                                ->orWhere('verses.keyword', 'LIKE', "%$keyword%");
                        });
                    })
                    ->when($chapter_id, function ($q) use ($chapter_id) {
                        $q->where('reciter_verses.chapter_id', $chapter_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        $q->where('reciter_verses.reciter_id', $reciter_id);
                    })
                    ->orderBy('reciter_verses.id', 'asc');

                return $query->get();
            });

            $this->status = "true";
            $this->message = trans('api_common.verses.success');
            $this->data['data'] = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage() . $ex->getLine();
        }
        $this->response();
    }


    /**
     * Get verses with resource collection (optimized version)
     *
     * @OA\Get(
     *     path="/api/verses-copy",
     *     tags={"Quran"},
     *     summary="Copy verses",
     *     description="Retrieve verses with resource collection and optimized caching. Returns verses, reciter, and chapter information.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="chapter_id",
     *         in="query",
     *         description="ID of the chapter",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="reciter_id",
     *         in="query",
     *         description="ID of the reciter",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Parameter(
     *         name="lang",
     *         in="query",
     *         description="Language code (ar, en, fr, ur, hi, id, ms, tr)",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Verses retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function versesCopy(Request $request)
    {
        try {
            $chapter_id = $request->chapter_id;
            $reciter_id = $request->reciter_id;
            $lang = $request->lang ?? App::getLocale();
            $cacheKey = "verses_{$chapter_id}_{$reciter_id}_{$lang}";

            $data = Cache::remember($cacheKey, now()->addDay(), function () use ($chapter_id, $reciter_id, $lang) {
                // Fetch verses
                $verses = ReciterVerse::leftJoin('verses', 'verses.id', '=', 'reciter_verses.verse_id')
                    ->leftJoin('verse_translations as vt_locale', function ($j) use ($lang) {
                        $j->on('vt_locale.verse_id', '=', 'reciter_verses.verse_id')
                            ->where('vt_locale.locale', '=', $lang);
                    })
                    ->leftJoin('verse_translations as vt_ar', function ($j) {
                        $j->on('vt_ar.verse_id', '=', 'reciter_verses.verse_id')
                            ->where('vt_ar.locale', '=', 'ar');
                    })
                    ->select([
                        'reciter_verses.id',
                        'reciter_verses.verse_id',
                        DB::raw('vt_locale.title as title'),
                        DB::raw('vt_ar.title as ar_title'),
                        'reciter_verses.file',
                        'reciter_verses.type',
                        'reciter_verses.chapter_id',
                        'reciter_verses.reciter_id',
                        'reciter_verses.ar_lyrics as lyrics',
                        'reciter_verses.file_duration'
                    ])
                    ->where('reciter_verses.status', 1)
                    ->where('reciter_verses.chapter_id', $chapter_id)
                    ->where('reciter_verses.reciter_id', $reciter_id)
                    ->orderBy('reciter_verses.id', 'asc')
                    ->get();

                // Remove is_favourite from appended attributes and as a property
                $verses->each(function ($verse) {
                    $verse->setAppends(array_diff($verse->getAppends(), ['is_favourite']));
                    unset($verse->is_favourite);
                });

                return [
                    'verses' => ResourcesReciterVerseResource::collection($verses)->response()->getData(true),
                    'reciter' => Reciter::select('reciters.id', 'reciters.image', 'reciter_translations.title')
                        ->join('reciter_translations', function ($j) use ($lang) {
                            $j->on('reciter_translations.reciter_id', '=', 'reciters.id')
                                ->where('reciter_translations.locale', '=', $lang);
                        })->where('reciters.id', $reciter_id)->first(),
                    'chapter' => Chapter::select('chapters.id', 'chapter_translations.title')
                        ->join('chapter_translations', function ($j) use ($lang) {
                            $j->on('chapter_translations.chapter_id', '=', 'chapters.id')
                                ->where('chapter_translations.locale', '=', $lang);
                        })->where('chapters.id', $chapter_id)->first(),
                ];
            });

            $this->status = "true";
            $this->message = trans('api_common.verses.success');
            $this->data = $data;
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage() . $ex->getLine();
        }

        $this->response();
    }

    /**
     * Mark or unmark reciter verse as favourite
     *
     * @OA\Post(
     *     path="/api/reciter-verse-favourite",
     *     tags={"Quran"},
     *     summary="Toggle verse favourite",
     *     description="Add or remove verse from user's favourites. Can favourite entire chapter or individual verses.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status", "reciter_id"},
     *             @OA\Property(property="status", type="integer", enum={0, 1}, description="0=remove from favourites, 1=add to favourites"),
     *             @OA\Property(property="reciter_id", type="integer", description="ID of the reciter"),
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter (for chapter-level favourite)"),
     *             @OA\Property(property="verse_id", type="integer", description="ID of the verse (for verse-level favourite)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Verse added to favourites"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciterVerseFavourite(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'status' => 'required',
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if (isset($request->chapter_id) && $request->chapter_id != "") {
                    if ($request->status == 1) {
                        $verses = ReciterVerse::select('id', 'verse_id')->where('chapter_id', $request->chapter_id)->where('reciter_id', $request->reciter_id)->get();
                        if (count($verses) > 0) {
                            foreach ($verses as $verse) {
                                $favourite = ReciterVerseFavourite::where('user_id', $user_id)->where('reciter_verse_id', $verse->id)->first();
                                if (empty($favourite)) {
                                    $favourite = new ReciterVerseFavourite;
                                    $favourite->user_id = $user_id;
                                    $favourite->chapter_id = $request->chapter_id;
                                    $favourite->reciter_id = $request->reciter_id;
                                    $favourite->verse_id = $verse->verse_id;
                                    $favourite->reciter_verse_id = $verse->id;
                                    $favourite->save();
                                }
                            }
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.verses.favourite');
                        $this->data = [];
                    } else {
                        ReciterVerseFavourite::where('user_id', $user_id)->where('chapter_id', $request->chapter_id)->where('reciter_id', $request->reciter_id)->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.verses.unfavourite');
                        $this->data = [];
                    }
                } else {
                    if ($request->status == 1) {
                        $favourite = ReciterVerseFavourite::where(['user_id' => $user_id])->where('verse_id', $request->verse_id)->where('reciter_id', $request->reciter_id)->first();
                        if (empty($favourite)) {
                            $rverse = ReciterVerse::where('verse_id', $request->verse_id)->where('reciter_id', $request->reciter_id)->first();
                            $favourite = new ReciterVerseFavourite;
                            $favourite->user_id = $user_id;
                            $favourite->chapter_id = $rverse->chapter_id;
                            $favourite->reciter_id = $request->reciter_id;
                            $favourite->verse_id = $request->verse_id;
                            $favourite->reciter_verse_id = $rverse->id;
                            $favourite->save();
                        }
                        $this->status = "true";
                        $this->message = trans('api_common.verses.verse_favorite');
                        $this->data = [];
                    } else {
                        ReciterVerseFavourite::where(['user_id' => $user_id, 'verse_id' => $request->verse_id, 'reciter_id' => $request->reciter_id])->delete();
                        $this->status = "true";
                        $this->message = trans('api_common.verses.verse_unfavorite');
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
     * Get list of favourite verses grouped by chapter
     *
     * @OA\Get(
     *     path="/api/reciter-verse-favourite-list",
     *     tags={"Quran"},
     *     summary="Get favourite verses",
     *     description="Retrieve paginated list of user's favourite verses grouped by chapter and reciter",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Favourite verses retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciterVerseFavouriteList(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $chapters = ReciterVerseFavourite::select(
                'chapters.id',
                DB::raw('ct.title as title'),
                'reciter_verse_favourites.reciter_id',
                DB::raw('rt.title as reciter_title')
            )
                ->leftJoin('chapters', 'reciter_verse_favourites.chapter_id', '=', 'chapters.id')
                ->leftJoin('chapter_translations as ct', function ($j) use ($locale) {
                    $j->on('ct.chapter_id', '=', 'chapters.id')->where('ct.locale', '=', $locale);
                })
                ->leftJoin('reciter_translations as rt', function ($j) use ($locale) {
                    $j->on('rt.reciter_id', '=', 'reciter_verse_favourites.reciter_id')->where('rt.locale', '=', $locale);
                })
                ->where('reciter_verse_favourites.user_id', $user_id)
                ->groupBy('reciter_verse_favourites.chapter_id', 'reciter_verse_favourites.reciter_id')
                ->orderBy('chapters.id', 'asc')
                ->paginate(10);
            if (isset($chapters[0])) {
                foreach ($chapters as $chapter) {
                    $verses = ReciterVerseFavourite::select([
                        'verses.id',
                        DB::raw('vt.title as title'),
                        'reciter_verses.id as reciter_verses_id',
                        'reciter_verses.file',
                        'reciter_verses.type',
                        'reciter_verses.chapter_id',
                        'reciter_verses.reciter_id',
                        DB::raw("reciter_verses.{$locale}_lyrics as lyrics"),
                        'reciter_verses.file_duration as duration'
                    ])
                        ->leftJoin('verses', 'reciter_verse_favourites.verse_id', '=', 'verses.id')
                        ->leftJoin('reciter_verses', 'reciter_verse_favourites.reciter_verse_id', '=', 'reciter_verses.id')
                        ->leftJoin('verse_translations as vt', function ($j) use ($locale) {
                            $j->on('vt.verse_id', '=', 'verses.id')->where('vt.locale', '=', $locale);
                        })
                        ->where(['reciter_verse_favourites.user_id' => $user_id])
                        ->where('reciter_verse_favourites.chapter_id', $chapter->id)
                        ->where('reciter_verse_favourites.reciter_id', $chapter->reciter_id)
                        ->orderBy('verses.id', 'asc')
                        ->get();
                    $chapter->verses = $verses;
                }
                $this->status = "true";
                $this->message = trans('api_common.verses.favourite_list_success');
                $this->data = $chapters;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.verses.favourite_list_fail');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage() . $ex->getLine();
        }
        $this->response();
    }

    /**
     * Get interactive verses for learning mode
     *
     * @OA\Post(
     *     path="/api/interactive-verses",
     *     tags={"Quran"},
     *     summary="Get interactive verses",
     *     description="Retrieve paginated verses for interactive learning mode with chapter and reciter information. Only returns audio type verses.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"chapter_id", "reciter_id"},
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter"),
     *             @OA\Property(property="reciter_id", type="integer", description="ID of the reciter")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Interactive verses retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function interactiveVerses(Request $request)
    {
        $input = $request->all();
        $this->forceEmptyDataAsObject();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required',
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $per_page = Config::get('constants.verse_in_group');
                $data = ReciterVerse::leftJoin('verses', 'verses.id', '=', 'reciter_verses.verse_id')
                    ->select('reciter_verses.id as reciter_verse_id', 'verses.id as verse_id', 'verses.description', 'reciter_verses.file', 'reciter_verses.type', 'reciter_verses.chapter_id', 'reciter_verses.reciter_id', 'reciter_verses.file_duration')
                    ->with(['chapter' => function ($query) {
                        $query->select('id')->with('translations');
                    }, 'reciter' => function ($query) {
                        $query->select('id', 'image', 'is_favourite')->with('translations');
                    }])
                    ->where(['reciter_verses.status' => 1])->where('reciter_verses.chapter_id', $request->chapter_id)->where('reciter_verses.reciter_id', $request->reciter_id)->where('reciter_verses.type', 'audio')
                    ->orderBy('verses.id', 'asc')
                    ->paginate($per_page);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.verses.success');
                    $this->data = $data;
                } else {
                    $this->status = "false";
                    $this->message = trans('api_common.verses.not_found');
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
     * Update user's current learning stage
     *
     * @OA\Post(
     *     path="/api/update-stage",
     *     tags={"Quran"},
     *     summary="Update user progress stage",
     *     description="Update user's current learning progress including current chapter and group position",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"current_chapter_id", "current_group"},
     *             @OA\Property(property="current_chapter_id", type="integer", description="ID of the current chapter user is learning"),
     *             @OA\Property(property="current_group", type="integer", description="Current group/verse number in the chapter")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Stage updated successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function updateStage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_chapter_id' => 'required',
            'current_group' => 'required',
        ]);
        if ($this->validate($validator)) {
            $user_data = EntitiesUser::where('id', Auth::user()->id)->first();
            if (!empty($user_data)) {
                $user_data->current_chapter_id = $request['current_chapter_id'];
                $user_data->current_group = $request['current_group'];
                $user_data->save();
                $this->status = "true";
                $this->message = trans('api_common.verses.update_stage');
            } else {
                $this->message = trans('api_user.get_lang_update.error');
            }
        }
        $this->response();
    }

    /**
     * Save verse recitation accuracy score
     *
     * @OA\Post(
     *     path="/api/save-accuracy",
     *     tags={"Quran"},
     *     summary="Save pronunciation accuracy",
     *     description="Save user's pronunciation accuracy score for a specific verse with description/feedback",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"chapter_id", "verse_id", "accuracy", "description"},
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter"),
     *             @OA\Property(property="verse_id", type="integer", description="ID of the verse"),
     *             @OA\Property(property="accuracy", type="number", format="float", description="Accuracy score (0-100)"),
     *             @OA\Property(property="description", type="string", description="Description or feedback about the recitation")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Accuracy saved successfully")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function saveAccuracy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required',
            'verse_id' => 'required',
            'accuracy' => 'required',
            'description' => 'required',
        ]);
        if ($this->validate($validator)) {
            $accuracy = new EntitiesVerseAccuracy();
            $accuracy->user_id = Auth::user()->id;
            $accuracy->chapter_id = $request['chapter_id'];
            $accuracy->verse_id = $request['verse_id'];
            $accuracy->accuracy = $request['accuracy'];
            $accuracy->description = $request['description'];
            $accuracy->save();

            $this->status = "true";
            $this->message = trans('api_common.verses.accuracy_save');
        }
        $this->response();
    }

    /**
     * Search verses by keyword (Shazam-like feature)
     *
     * @OA\Post(
     *     path="/api/search-shazam",
     *     tags={"Quran"},
     *     summary="Search audio/Shazam",
     *     description="Search for verses by keyword across multiple languages. Similar to Shazam feature for finding Quran verses.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"keyword"},
     *             @OA\Property(property="keyword", type="string", description="Search keyword in Arabic or any supported language")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Search results retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function searchShazam(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $search = normalizedArabic($request->keyword);

                $data = Verse::select('verses.id', DB::raw('vt.title as title'), 'verses.description', 'verses.chapter_id')
                    ->join('verse_translations as vt', function ($j) use ($locale) {
                        $this->forceEmptyDataAsObject();
                    })
                    ->where('verses.status', 1)
                    ->where(function ($query) use ($search) {
                        $query->where('verses.search_title', 'LIKE', '%' . $search . '%')
                            ->orWhere('verses.search_title', 'LIKE', '% ' . $search . ' %')
                            ->orWhereExists(function ($sub) use ($search) {
                                $sub->select(DB::raw(1))
                                    ->from('verse_translations')
                                    ->whereColumn('verse_translations.verse_id', 'verses.id')
                                    ->where('verse_translations.title', 'LIKE', '%' . $search . '%');
                            });
                    })
                    ->with(['chapter' => function ($query) use ($locale) {
                        $query->select('chapters.id', DB::raw('ct.title as title'), 'chapters.image')
                            ->join('chapter_translations as ct', function ($j) use ($locale) {
                                $j->on('ct.chapter_id', '=', 'chapters.id')->where('ct.locale', '=', $locale);
                            });
                    }])
                    ->orderBy('verses.id', 'asc')->paginate(10);
                if (isset($data[0])) {
                    $this->status = "true";
                    $this->message = trans('api_common.search.success');
                    $this->data = $data;
                } else {
                    $this->status = "true";
                    $this->message = trans('api_common.search.not_found');
                    $this->data = [];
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
     * Mark or unmark chapter verse as favourite
     *
     * @OA\Post(
     *     path="/api/reciter_chapter_favourite",
     *     tags={"Quran"},
     *     summary="Toggle chapter favourite",
     *     description="Add or remove chapter verse from user's favourites. Supports marking entire chapter (verse_number=-1) or specific verse.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status", "reciter_id", "chapter_id", "verse_number"},
     *             @OA\Property(property="status", type="integer", enum={0, 1}, description="0=remove from favourites, 1=add to favourites"),
     *             @OA\Property(property="reciter_id", type="integer", description="ID of the reciter"),
     *             @OA\Property(property="chapter_id", type="integer", description="ID of the chapter"),
     *             @OA\Property(property="verse_number", type="integer", description="Verse number (-1 for entire chapter, or specific verse number)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Chapter added to favourites"),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciter_chapter_favourite(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;

        $validator = Validator::make($request->all(), [
            'status' => 'required',
            'reciter_id' => 'required',
            'chapter_id' => 'required',
            'verse_number' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                if ($request->status == 1) {
                    $favourite = ReciterChapterFavourite::where(['user_id' => $user_id])
                        ->where('chapter_id', $request->chapter_id)
                        ->where('reciter_id', $request->reciter_id)
                        ->where('verse_number', $request->verse_number)->first();
                    if (empty($favourite)) {
                        $rchapter = ReciterChapter::where(['chapter_id' => $request->chapter_id])->where('reciter_id', $request->reciter_id)->first();
                        $favourite = new ReciterChapterFavourite;
                        $favourite->user_id = $user_id;
                        $favourite->chapter_id = $rchapter->chapter_id;
                        $favourite->reciter_id = $request->reciter_id;
                        $favourite->verse_number = $request->verse_number;
                        $favourite->reciter_chapter_id = $rchapter->id;
                        $favourite->save();
                    }
                    $this->status = "true";
                    if ($request->verse_number == -1) {
                        ReciterChapterFavourite::where('user_id', $user_id)->where('reciter_id', $request->reciter_id)->where('chapter_id', $request->chapter_id)->where('verse_number', '!=', -1)->delete();
                        $this->message = trans('api_common.verses.favourite');
                    } else {
                        $this->message = trans('api_common.verses.verse_favorite');
                    }

                    $this->data = [];
                } else {
                    $r_delete = ReciterChapterFavourite::where(['user_id' => $user_id])->where('chapter_id', $request->chapter_id)->where('reciter_id', $request->reciter_id);
                    if ($request->verse_number != -1) {
                        $r_delete = $r_delete->where('verse_number', $request->verse_number);
                    }
                    $r_delete = $r_delete->delete();
                    $this->status = "true";
                    if ($request->verse_number == -1) {
                        $this->message = trans('api_common.verses.unfavourite');
                    } else {
                        $this->message = trans('api_common.verses.verse_unfavorite');
                    }

                    $this->data = [];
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
     * Get list of favourite chapter verses
     *
     * @OA\Get(
     *     path="/api/reciter-chapter-favourite-list",
     *     tags={"Quran"},
     *     summary="Get favourite chapters",
     *     description="Retrieve paginated list of user's favourite chapter verses with lyrics, timing, and verse details",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="true"),
     *             @OA\Property(property="message", type="string", example="Favourite chapters retrieved successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     *
     * @param Request $request
     * @return void
     */
    public function reciterChapterFavouriteList(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $chapters = ReciterChapterFavourite::select([
                'chapters.id as chapter_id',
                'reciter_chapter_favourites.reciter_id',
                'reciter_chapter_favourites.reciter_chapter_id',
                DB::raw('ct.title as title'),
                'reciter_chapters.id',
                'reciter_chapters.file',
                'reciter_chapters.type',
                'reciter_chapters.file_duration',
                DB::raw("reciter_chapters.{$locale}_lyrics as lyrics"),
                DB::raw("reciter_chapters.{$locale}_lyrics_time as lyrics_time"),
                'reciter_chapters.ar_lyrics_time',
                DB::raw('rt.title as reciter_title'),
                'reciter_chapter_favourites.verse_number',
            ])
                ->leftJoin('reciter_chapters', 'reciter_chapter_favourites.reciter_chapter_id', '=', 'reciter_chapters.id')
                ->leftJoin('chapters', 'reciter_chapters.chapter_id', '=', 'chapters.id')
                ->leftJoin('reciters', 'reciters.id', '=', 'reciter_chapter_favourites.reciter_id')
                ->leftJoin('chapter_translations as ct', function ($j) use ($locale) {
                    $j->on('ct.chapter_id', '=', 'chapters.id')->where('ct.locale', '=', $locale);
                })
                ->leftJoin('reciter_translations as rt', function ($j) use ($locale) {
                    $j->on('rt.reciter_id', '=', 'reciters.id')->where('rt.locale', '=', $locale);
                })
                ->where('reciter_chapter_favourites.user_id', $user_id)
                ->whereNotNull('chapters.id')
                ->groupBy('reciter_chapter_favourites.chapter_id', 'reciter_chapter_favourites.reciter_id')
                ->orderBy('chapters.id', 'asc')
                ->paginate(10);

            if (isset($chapters[0])) {
                $this->forceEmptyDataAsObject();
                foreach ($chapters as $chapter) {
                    $verses = [];
                    $ar_verses = [];
                    $favourites = ReciterChapterFavourite::where(['user_id' =>  $user_id])
                        ->where('chapter_id', $chapter->chapter_id)
                        ->where('reciter_id', $chapter->reciter_id)
                        ->orderBy('verse_number', 'asc')
                        ->pluck('verse_number')
                        ->toArray();
                    if (!in_array(-1, $favourites)) {
                        if (!empty($chapter->lyrics_time)) {
                            $lyrics_times = json_decode($chapter->lyrics_time);
                            $start_time = "00:00:00";
                            foreach ($lyrics_times as $key => $lyrics_time) {
                                if (in_array($key, $favourites)) {
                                    $lyrics_time->verse_number = $key;
                                    $lyrics_time->start_time = $start_time;
                                    $lyrics_time->chapter_id = $chapter->chapter_id;
                                    $lyrics_time->reciter_id = $chapter->reciter_id;
                                    $verses[] = $lyrics_time;
                                }
                                $start_time = $lyrics_time->time;
                            }
                        }
                        if (!empty($chapter->ar_lyrics_time)) {
                            $ar_lyrics_times = json_decode($chapter->ar_lyrics_time);
                            $start_time = "00:00:00";
                            foreach ($ar_lyrics_times as $key => $ar_lyrics_time) {
                                if (in_array($key, $favourites)) {
                                    $ar_lyrics_time->verse_number = $key;
                                    $ar_lyrics_time->start_time = $start_time;
                                    $ar_verses[] = $ar_lyrics_time;
                                }
                                $start_time = $ar_lyrics_time->time;
                            }
                        }
                    } else {
                        if (!empty($chapter->lyrics_time)) {
                            $lyrics_times = json_decode($chapter->lyrics_time);
                            $start_time = "00:00:00";
                            foreach ($lyrics_times as $key => $lyrics_time) {
                                $lyrics_time->verse_number = $key;
                                $lyrics_time->start_time = $start_time;
                                $lyrics_time->chapter_id = $chapter->chapter_id;
                                $lyrics_time->reciter_id = $chapter->reciter_id;
                                $verses[] = $lyrics_time;
                                $start_time = $lyrics_time->time;
                            }
                        }
                        if (!empty($chapter->ar_lyrics_time)) {
                            $ar_lyrics_times = json_decode($chapter->ar_lyrics_time);
                            $start_time = "00:00:00";
                            foreach ($ar_lyrics_times as $key => $ar_lyrics_time) {
                                $ar_lyrics_time->verse_number = $key;
                                $ar_lyrics_time->start_time = $start_time;
                                $ar_verses[] = $ar_lyrics_time;
                                $start_time = $ar_lyrics_time->time;
                            }
                        }
                    }
                    $chapter->verses = $verses;
                    $chapter->ar_verses = $ar_verses;
                    $chapter->isFullChapterFavourite = $chapter->verse_number == -1 ? true : false;
                }
                $this->status = "true";
                $this->message = trans('api_common.verses.favourite_list_success');
                $this->data = $chapters;
            } else {
                $this->status = "true";
                $this->message = trans('api_common.verses.favourite_list_fail');
                $this->data = [];
            }
        } catch (\Exception $ex) {
            $this->status = "false";
            $this->message = trans('api_common.somewrong');
            $this->data = $ex->getMessage() . $ex->getLine();
        }
        $this->response();
    }

    /**
     * Generate verse numbers for all chapters
     *
     * @OA\Post(
     *     path="/api/generate-verse-number",
     *     tags={"Quran"},
     *     summary="Generate verse numbers",
     *     description="Administrative function to generate and update verse numbers for all chapters in the database",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="string",
     *             example="verse_number_generated"
     *         )
     *     )
     * )
     *
     * @return string
     */
    public function generate_verse_number()
    {
        $chapters = Chapter::with('verses')->orderBy('id', 'desc')->get();

        foreach ($chapters as $key => $chapter) {
            $verse_number = 0;
            foreach ($chapter->verses()->orderBy('chapter_id', 'ASC')->get() as $verse) {
                $verse->verse_number = ++$verse_number;
                $verse->save();
            }
        }

        return 'verse_number_generated';
    }
}
