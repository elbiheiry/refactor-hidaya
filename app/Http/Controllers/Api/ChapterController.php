<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\ApiController;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Modules\Quran\Entities\{Chapter, Verse, VerseAccuracy};
use Modules\Reciter\Entities\{Reciter, ReciterVerse, ReciterVerseFavourite, ReciterChapter, ReciterChapterFavourite};
use App\Models\{Bookmark, User, VerseAccuracy as ModelsVerseAccuracy};
use Illuminate\Support\Facades\{App, Config, DB, Auth, Cache, Log};
use Illuminate\Pagination\LengthAwarePaginator;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response;
use Modules\Reciter\Http\Resources\ReciterVerseResource as ResourcesReciterVerseResource;

class ChapterController extends ApiController
{

    public $locales;
    public function __construct($locales = ['ar', 'en', 'fr', 'ur', 'hi', 'id', 'ms', 'tr'])
    {
        $this->locales = $locales;

        if (isset(getallheaders()['lang']))
            App::setLocale(getallheaders()['lang']);
        elseif (isset(getallheaders()['Lang']))
            App::setLocale(getallheaders()['Lang']);
    }

    /**
     * Get all chapters from database
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Chapters fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Al-Fatiha","image":"chapter.png","verses_count":7}],"total":114}}'])]
    #[QueryParameter(name: 'for_kids', type: 'int', required: false, description: '1 for kids chapters, 0 for general chapters'), QueryParameter(name: 'is_quran_streaming', type: 'int', required: false), QueryParameter(name: 'reciter_id', type: 'int', required: false)]
    public function chapters(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($request->all(), []);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $select_fields = "id," . $locale . "_title as title,image";

                $duas = Chapter::selectRaw($select_fields)->withCount('verses')->where('status', 1);
                if (isset($input['for_kids'])) {
                    $for_kids = $input['for_kids'];

                    $duas = $duas->where('for_kids', $for_kids);
                }
                if ($request->is_quran_streaming && $request->reciter_id) {
                    $chapter_ids = ReciterChapter::selectRaw('DISTINCT(chapter_id)')->where('reciter_id', $request->reciter_id)->where('status', 1)->pluck('chapter_id')->toArray();
                    $duas = $duas->whereIn('id', $chapter_ids);
                } elseif ($request->reciter_id) {
                    $chapter_ids = ReciterVerse::selectRaw('DISTINCT(chapter_id)')->where('reciter_id', $request->reciter_id)->where('status', 1)->pluck('chapter_id')->toArray();
                    $duas = $duas->whereIn('id', $chapter_ids);
                }
                $duas = $duas->orderBy('id', 'ASC')->paginate(20);
                if (isset($duas[0])) {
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Chapter details fetched successfully.","data":{"id":1,"file":"chapter.mp3","chapter_id":1,"type":"audio","file_duration":"00:45:00","lyrics":"...","duration":"00:10:00","favourites":[1,2,3],"bookmarks":[1]}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'reciter_id', type: 'int', required: true), QueryParameter(name: 'verse_id', type: 'int', required: false)]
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
                    ->leftJoin('reciter_chapter_durations', 'reciter_chapters.id', DB::raw('reciter_chapter_durations.reciter_chapter_id AND reciter_chapter_durations.user_id= "' . $user->id . '"'))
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
     * Get reciter chapter (optimized version with safer joins)
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Chapter fetched successfully.","data":{"id":1,"file":"url","lyrics":"text","lyrics_time":[],"favourites":[],"bookmarks":[],"chapter":{"title":"Al-Fatiha"}}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'reciter_id', type: 'int', required: true), QueryParameter(name: 'verse_id', type: 'int', required: false)]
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
                    ->with('chapter:id,' . $locale . '_title as title')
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
                    $this->data = [];
                }
            } catch (\Throwable $ex) {
                Log::error('reciter_chapter error: ' . $ex->getMessage(), ['exception' => $ex]);
                $this->status = "false";
                $this->message = trans('api_common.somewrong');
                $this->data = [];
            }
        }
        $this->response();
    }

    /**
     * Get verses with caching support
     *
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verses fetched successfully.","data":{"data":[{"id":1,"verse_id":1,"title":"In the name of Allah","file":"verse.mp3","type":"audio","chapter_id":1,"reciter_id":1}]}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: false), QueryParameter(name: 'reciter_id', type: 'int', required: false), QueryParameter(name: 'keyword', type: 'string', required: false), QueryParameter(name: 'lang', type: 'string', required: false)]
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
                    ->selectRaw("reciter_verses.id,verse_id,{$lang}_title as title, ar_title,file,type,reciter_verses.chapter_id,reciter_verses.reciter_id,ar_lyrics as lyrics,file_duration")
                    ->where('reciter_verses.status', 1)
                    ->when($keyword, function ($q) use ($keyword, $lang) {
                        $q->where(function ($q2) use ($keyword, $lang) {
                            $q2->where('verses.search_title', 'LIKE', "%$keyword%")
                                ->orWhereRaw("MATCH(verses.{$lang}_title) AGAINST(? IN BOOLEAN MODE)", [$keyword])
                                ->orWhere('verses.keyword', 'LIKE', "%$keyword%");
                        });
                    })
                    ->when($chapter_id, function ($q) use ($chapter_id) {
                        $q->where('reciter_verses.chapter_id', $chapter_id);
                    })
                    ->when($reciter_id, function ($q) use ($reciter_id) {
                        $q->where('reciter_verses.reciter_id', $reciter_id);
                    })
                    ->with([
                        'chapter:id,' . $lang . '_title as title',
                        'reciter:id,' . $lang . '_title as title,' . $lang . '_description as description,image,is_favourite'
                    ])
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verses fetched successfully.","data":[{"reciter_verse_id":1,"verse_id":1,"title":"Verse Title","file":"url","lyrics":"text"}]}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'reciter_id', type: 'int', required: true)]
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
                    ->select([
                        'reciter_verses.id',
                        'reciter_verses.verse_id',
                        "verses.{$lang}_title as title",
                        'verses.ar_title',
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
                    'reciter' => Reciter::select('id', $lang . '_title as title', 'image')->where('id', $reciter_id)->first(),
                    'chapter' => Chapter::select('id', $lang . '_title as title')->where('id', $chapter_id)->first(),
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verse marked as favourite.","data":[]}'])]
    #[QueryParameter(name: 'status', type: 'int', required: true, description: '1 for favourite, 0 for unfavourite'), QueryParameter(name: 'reciter_id', type: 'int', required: true), QueryParameter(name: 'chapter_id', type: 'int', required: false), QueryParameter(name: 'verse_id', type: 'int', required: false)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Favourite verses list fetched successfully.","data":{"current_page":1,"data":[{"id":1,"title":"Al-Fatiha","reciter_title":"Sheikh Mishary","verses":[{"id":1,"title":"Verse 1","file":"verse.mp3"}]}]}}'])]
    public function reciterVerseFavouriteList(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $chapter_fields = "chapters.id,chapters." . $locale . "_title as title,reciter_id,reciters." . $locale . "_title as reciter_title";
            $chapters = ReciterVerseFavourite::selectRaw($chapter_fields)->leftjoin('chapters', 'chapter_id', 'chapters.id')->leftjoin('reciters', 'reciter_id', 'reciters.id')->where('user_id', $user_id)->groupBy('chapter_id', 'reciter_id')->orderBy('chapters.id', 'asc')->paginate(10);
            $verse_field = "verses.id," . $locale . "_title as title,reciter_verses.id as reciter_verses_id,reciter_verses.file,type,reciter_verses.chapter_id,reciter_verses.reciter_id," . $locale . "_lyrics as lyrics,file_duration as duration";
            if (isset($chapters[0])) {
                foreach ($chapters as $chapter) {
                    $verses = ReciterVerseFavourite::selectRaw($verse_field)
                        ->leftjoin('verses', 'reciter_verse_favourites.verse_id', 'verses.id')
                        ->leftjoin('reciter_verses', 'reciter_verse_favourites.reciter_verse_id', 'reciter_verses.id')
                        ->where(['user_id' => $user_id])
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verses fetched successfully.","data":{"current_page":1,"data":[{"reciter_verse_id":1,"verse_id":1,"title":"Verse Title","file":"url","chapter":{"title":"Chapter"},"reciter":{"title":"Reciter"}}]}}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'reciter_id', type: 'int', required: true)]
    public function interactiveVerses(Request $request)
    {
        $input = $request->all();
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required',
            'reciter_id' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $per_page = Config::get('constants.verse_in_group');
                $locale = App::getLocale();
                $select_field = "reciter_verses.id as reciter_verse_id,verses.id as verse_id," . $locale . "_title as title,description,file,type,reciter_verses.chapter_id,reciter_verses.reciter_id," . $locale . "_lyrics as lyrics,file_duration";
                $select_fields = "id," . $locale . "_title as title";
                $select_fields_reciter = "id," . $locale . "_title as title," . $locale . "_description as description,image,is_favourite";
                $data = ReciterVerse::leftJoin('verses', 'verses.id', '=', 'reciter_verses.verse_id')->selectRaw($select_field)
                    ->where(['reciter_verses.status' => 1])->where('reciter_verses.chapter_id', $request->chapter_id)->where('reciter_verses.reciter_id', $request->reciter_id)->where('reciter_verses.type', 'audio')
                    ->with(array('chapter' => function ($query) use ($select_fields) {
                        $query->selectRaw($select_fields);
                    }))
                    ->with(array('reciter' => function ($query) use ($select_fields_reciter) {
                        $query->selectRaw($select_fields_reciter);
                    }))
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Stage updated successfully.","data":[]}'])]
    #[QueryParameter(name: 'current_chapter_id', type: 'int', required: true), QueryParameter(name: 'current_group', type: 'int', required: true)]
    public function updateStage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_chapter_id' => 'required',
            'current_group' => 'required',
        ]);
        if ($this->validate($validator)) {
            $user_data = User::where('id', Auth::user()->id)->first();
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Accuracy saved successfully.","data":[]}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'verse_id', type: 'int', required: true), QueryParameter(name: 'accuracy', type: 'string', required: true), QueryParameter(name: 'description', type: 'string', required: true)]
    public function saveAccuracy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'chapter_id' => 'required',
            'verse_id' => 'required',
            'accuracy' => 'required',
            'description' => 'required',
        ]);
        if ($this->validate($validator)) {
            $accuracy = new ModelsVerseAccuracy();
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Search successful.","data":{"current_page":1,"data":[{"id":1,"title":"Verse Title","description":"Verse text","chapter":{"title":"Chapter Name","image":"url"}}]}}'])]
    #[QueryParameter(name: 'keyword', type: 'string', required: true)]
    public function searchShazam(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'keyword' => 'required',
        ]);
        if ($this->validate($validator)) {
            try {
                $locale = App::getLocale();
                $search = normalizedArabic($request->keyword);

                $select_fields = "id," . $locale . "_title as title,description,chapter_id";
                $select_chapter_fields = "id," . $locale . "_title as title,image";

                $data = Verse::selectRaw($select_fields)->where('status', 1)
                    ->where(function ($query) use ($search) {
                        $query->where("search_title", 'LIKE', '%' . $search . '%')->orWhere("search_title", 'LIKE', '% ' . $search . ' %');

                        foreach ($this->locales as $value) {
                            $query->orWhere($value . "_title", 'LIKE', '% ' . $search . ' %')->orWhere($value . "_title", 'LIKE', '%' . $search . '%');
                        }
                    })
                    ->with(['chapter' => function ($query) use ($select_chapter_fields) {
                        $query->selectRaw($select_chapter_fields);
                    }])
                    ->orderBy('id', 'asc')->paginate(10);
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Action completed successfully.","data":[]}'])]
    #[QueryParameter(name: 'chapter_id', type: 'int', required: true), QueryParameter(name: 'reciter_id', type: 'int', required: true), QueryParameter(name: 'verse_number', type: 'int', required: true)]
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
     * @param Request $request
     * @return void
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Favourites fetched successfully.","data":{"current_page":1,"data":[{"id":1,"chapter":{"title":"Chapter Name"},"reciter":{"title":"Reciter Name"},"verse_number":1}]}}'])]
    #[QueryParameter(name: 'user_id', type: 'int', required: false, description: 'Optional user ID')]
    public function reciterChapterFavouriteList(Request $request)
    {
        $input = $request->all();
        $user_id = Auth::user()->id;
        try {
            $locale = App::getLocale();
            $select_fields = "chapters.id as chapter_id,reciter_chapter_favourites.reciter_id,reciter_chapter_favourites.reciter_chapter_id,chapters." . $locale . "_title as title,reciter_chapters.id, file, type, file_duration, " . $locale . "_lyrics as lyrics," . $locale . "_lyrics_time as lyrics_time, ar_lyrics_time,reciters." . $locale . "_title as reciter_title,verse_number";
            $chapters = ReciterChapterFavourite::selectRaw($select_fields)
                ->leftjoin('reciter_chapters', 'reciter_chapter_id', 'reciter_chapters.id')
                ->leftjoin('chapters', 'reciter_chapters.chapter_id', 'chapters.id')
                ->leftJoin('reciters', 'reciters.id', 'reciter_chapter_favourites.reciter_id')
                ->where('user_id', $user_id)
                ->whereNotNull('chapters.id') // Exclude records where chapter_id is null
                ->groupBy('reciter_chapter_favourites.chapter_id', 'reciter_chapter_favourites.reciter_id')
                ->orderBy('chapters.id', 'asc')
                ->paginate(10);

            if (isset($chapters[0])) {
                $filteredChapters = collect();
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
     * @return string
     */
    #[Response(200, 'Successful operation', 'application/json', 'object', 'json', ['{"status":"true","message":"Verse numbers generated successfully.","data":[]}'])]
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
