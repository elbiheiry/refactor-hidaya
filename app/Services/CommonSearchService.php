<?php

namespace App\Services;

use App\Services\Concerns\{ArabicSearch, QuranSearch, QuranSearchResults};
use App\Transformers\{ReciterTransformer, AthkarTransformer, DuaTransformer, MusicTransformer};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, Cache};
use Modules\Athkar\Entities\AthkarCategory as EntitiesAthkarCategory;
use Modules\Dua\Entities\DuaCategory as EntitiesDuaCategory;
use Modules\Music\Entities\MusicAlbum as EntitiesMusicAlbum;
use Modules\Reciter\Entities\Reciter;

class CommonSearchService
{
    use ArabicSearch, QuranSearch, QuranSearchResults;

    /**
     * Search supported content types using validated request input.
     *
     * @return array{status: string, message: string, data: mixed}
     */
    public function search(Request $request): array
    {
        $input = $request->all();

        try {
            $type = strtoupper(trim((string) ($input['type'] ?? '')));
            $locale = App::getLocale();

            switch ($type) {
                case 'QURAN':
                    $subType = $this->normalizeQuranSubType($input['sub_type'] ?? null);
                    $request->merge(['sub_type' => $subType]);

                    $cacheVersion = $subType === 'CHAPTER' ? 'v8' : ($subType === 'VERSE' ? 'v10' : 'v9');
                    $cacheKey = 'chapters_search_empty_' . $cacheVersion . '_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5(trim(normalizedArabic((string) $request->keyword)) . "\0" . trim((string) $request->keyword) . "\0" . $subType . "\0" . ($request->page ?? 1));
                    if (Cache::has($cacheKey)) {
                        $data = Cache::get($cacheKey);
                    } else {
                        // Avoid caching paginator/model graphs (slow serialize/unserialize on Redis).
                        $data = $this->searchVerses($request, $locale);
                        if (!$this->hasSearchResults($data)) {
                            Cache::put($cacheKey, $data, now()->addMinute());
                        }
                    }

                    break;

                case 'DUA':
                    $duaTransformer = new DuaTransformer();
                    $duaCacheKey = 'search_dua_v3_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                    $data = Cache::remember($duaCacheKey, now()->addHours(4), function () use ($request, $duaTransformer) {
                        $q = EntitiesDuaCategory::select(['id', 'image', 'for_kids'])
                            ->with('translations')
                            ->withCount(['subcategory as subcategory_count' => function ($query) {
                                $query->where('status', 1);
                            }])
                            ->where('status', 1);
                        if ($request->keyword) {
                            $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                        }
                        $result = $q->orderBy('id', 'ASC')->paginate(10);
                        $result->getCollection()->transform(function ($category) use ($duaTransformer) {
                            $transformed = $duaTransformer->transformCategory($category);
                            $transformed['for_kids'] = (int) ($category->for_kids ?? 0);

                            return $transformed;
                        });
                        return $result;
                    });
                    break;

                case 'ATHKAR':
                    $athkarTransformer = new AthkarTransformer();
                    $athkarCacheKey = 'search_athkar_v3_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                    $data = Cache::remember($athkarCacheKey, now()->addHours(4), function () use ($request, $athkarTransformer) {
                        $q = EntitiesAthkarCategory::select(['id', 'image', 'for_kids'])
                            ->with('translations')
                            ->withCount(['subcategory as subcategory_count' => function ($query) {
                                $query->where('status', 1);
                            }])
                            ->where('status', 1);
                        if ($request->keyword) {
                            $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                        }
                        $result = $q->orderBy('id', 'ASC')->paginate(10);
                        $result->getCollection()->transform(function ($category) use ($athkarTransformer) {
                            $transformed = $athkarTransformer->transformCategory($category);
                            $transformed['for_kids'] = (int) ($category->for_kids ?? 0);

                            return $transformed;
                        });
                        return $result;
                    });
                    break;

                case 'RECITER':
                    $reciterTransformer = new ReciterTransformer();
                    $apiUser = $request->user('api');
                    $userId = (int) ($apiUser?->id ?? Auth::guard('api')->id() ?? Auth::id() ?? 0);
                    $q = Reciter::query()
                        ->select(['id', 'image'])
                        ->with('translations')
                        ->withCount('followers as no_of_following')
                        ->where('status', 1);

                    if ($userId > 0) {
                        $q->withCount(['followers as is_following' => function ($query) use ($userId) {
                            $query->where('user_id', $userId);
                        }]);
                    } else {
                        $q->selectRaw('0 as is_following');
                    }

                    if ($request->keyword) {
                        $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                    }

                    $data = $q->orderBy('id', 'ASC')->paginate(10);
                    $data->getCollection()->transform(fn($reciter) => $reciterTransformer->transformReciter($reciter));
                    break;

                case 'ANASHEED':
                    $musicTransformer = new MusicTransformer();
                    $anasheedCacheKey = 'search_anasheed_v2_' . $locale . '_' . md5($request->keyword . ($request->page ?? 1));
                    $data = Cache::remember($anasheedCacheKey, now()->addHours(4), function () use ($request, $musicTransformer) {
                        // has('songs') uses WHERE EXISTS — no leftJoin+groupBy needed
                        $q = EntitiesMusicAlbum::select(['id', 'image', 'for_kids'])->with('translations')
                            ->where('status', 1)->has('songs');
                        if ($request->keyword) {
                            $q->whereTranslationLike('title', '%' . $request->keyword . '%');
                        }
                        $result = $q->orderBy('id', 'ASC')->paginate(10);
                        $result->getCollection()->transform(function ($album) use ($musicTransformer) {
                            $transformed = $musicTransformer->transformAlbum($album);
                            $transformed['for_kids'] = (int) ($album->for_kids ?? 0);

                            return $transformed;
                        });
                        return $result;
                    });
                    break;
                default:
                    $status = "false";
                    $message = trans('api_common.somewrong');
                    $data = new \stdClass();
                    return compact('status', 'message', 'data');
            }
            if ($this->hasSearchResults($data)) {
                $status = "true";
                $message = trans('api_common.search.success');
            } else {
                $status = "true";
                $message = trans('api_common.search.not_found');
                $data = [];
            }
            if ($type === 'QURAN' && $subType === 'VERSE' && $request->boolean('include_suggestions')) {
                $suggestions = $this->hasSearchResults($data)
                    ? []
                    : $this->suggestArabicSearchWords((string) $request->keyword);
            }
        } catch (\Exception $ex) {
            $status = "false";
            $message = trans('api_common.somewrong');
            $data = $ex->getMessage() . $ex->getLine();
        }

        $result = compact('status', 'message', 'data');
        if (isset($suggestions)) {
            $result['suggestions'] = $suggestions;
        }

        return $result;
    }

    protected function hasSearchResults($data): bool
    {
        if (is_array($data)) {
            return !empty($data);
        }

        if ($data instanceof \Illuminate\Contracts\Pagination\Paginator) {
            return count($data->items()) > 0;
        }

        if ($data instanceof \Illuminate\Support\Collection) {
            return $data->isNotEmpty();
        }

        return !empty($data);
    }
}
