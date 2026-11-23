<?php

namespace App\Services;

use App\Http\Resources\VerseResource;
use App\Transformers\{ReciterTransformer, AthkarTransformer, DuaTransformer, MusicTransformer};
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{App, Auth, Cache, DB, Http};
use Modules\Athkar\Entities\AthkarCategory as EntitiesAthkarCategory;
use Modules\Dua\Entities\DuaCategory as EntitiesDuaCategory;
use Modules\Music\Entities\MusicAlbum as EntitiesMusicAlbum;
use Modules\Quran\Entities\Chapter;
use Modules\Reciter\Entities\Reciter;

class CommonSearchService
{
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

                    $cacheKey = 'chapters_search_empty_v4_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5(trim(normalizedArabic((string) $request->keyword)) . $subType . ($request->page ?? 1));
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
        } catch (\Exception $ex) {
            $status = "false";
            $message = trans('api_common.somewrong');
            $data = $ex->getMessage() . $ex->getLine();
        }

        return compact('status', 'message', 'data');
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

    protected function quranSearchCacheVersion(): int
    {
        return (int) Cache::get('quran_search_cache_version_v2', 0);
    }

    protected function normalizeQuranSubType($subType): string
    {
        $normalized = strtoupper(trim((string) $subType));

        if (in_array($normalized, ['CHAPTER', 'SURAH'], true)) {
            return 'CHAPTER';
        }

        if (in_array($normalized, ['TOPIC', 'KEYWORD'], true)) {
            return 'TOPIC';
        }

        if (in_array($normalized, ['VERSE', 'VERSES', 'AYAH', 'AYA', ''], true)) {
            return 'VERSE';
        }

        return 'VERSE';
    }

    /**
     * Search verses with advanced filtering
     *
     * @param Request $request
     * @param string $locale
     * @return mixed
     */
    protected function searchVerses($request, $locale)
    {
        // Short ayah queries match the complete normalized text, not substrings.
        $search       = $this->normalizeArabicForSearch((string) $request->keyword);
        $searchTokens = $this->extractArabicSearchTokens($search);
        $subType      = $this->normalizeQuranSubType($request->sub_type ?? null);
        $normalizedKeywordLength = mb_strlen(preg_replace('/\s+/u', '', $search) ?? '', 'UTF-8');
        $allowContainedWordMatches = $normalizedKeywordLength >= ($subType === 'VERSE' ? 4 : 3);
        $tokenVariantGroups = [];
        if ($allowContainedWordMatches && !empty($searchTokens)) {
            foreach (array_slice($searchTokens, 0, 12) as $token) {
                $variants = $this->buildArabicTokenVariants((string) $token);
                if (!empty($variants)) {
                    $tokenVariantGroups[] = $variants;
                }
            }
        }
        $preferredLocales = array_values(array_unique([$locale, 'ar']));
        $isChapter    = ($subType === 'CHAPTER');
        $isTopic      = ($subType === 'TOPIC');
        // Detect Arabic by the keyword itself — not the UI locale.
        // search_title columns store Arabic text; Arabic keywords must always use FULLTEXT
        // regardless of the user's display language.
        $isArabic     = (bool) preg_match('/[\x{0600}-\x{06FF}]/u', $request->keyword);

        // Special intent: "<chapter name> رقم <verse>" should resolve directly
        // to that chapter/verse instead of broad keyword matching.
        $explicitTarget = null;
        if (!$isChapter && !$isTopic && $isArabic) {
            $explicitTarget = $this->parseArabicChapterVerseTarget((string) $request->keyword);
        }

        // For Arabic VERSE exact search, rely on one deterministic normalized pipeline.
        // This avoids DB collation/orthography variance in mixed SQL conditions.
        if ($isArabic && !$isChapter && !$isTopic && empty($explicitTarget) && !$allowContainedWordMatches) {
            $pipelineCacheKey = 'quran_pipeline_exact_v6_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5($search . ($request->page ?? 1));
            if (Cache::has($pipelineCacheKey)) {
                return Cache::get($pipelineCacheKey);
            }

            // Normalize stored text as well to handle Quranic marks in older indexes.
            $fallbackResult = $this->phpNormalizedArabicExactVerseFallback($request, $locale, $search, $searchTokens, false);
            if ($this->hasSearchResults($fallbackResult)) {
                return $fallbackResult;
            }

            // Cache empty outcomes very briefly to avoid stale misses.
            Cache::put($pipelineCacheKey, $fallbackResult, now()->addMinutes(1));
            return $fallbackResult;
        }

        // Raw keyword pattern for LIKE against translation tables — do NOT normalize non-Arabic input
        $rawKeyword = trim((string) $request->keyword);
        $rawPattern = '%' . $rawKeyword . '%';
        $unquotedKeyword = trim($rawKeyword, "\"' \t\n\r\0\x0B");
        $topicKeywordCandidates = array_values(array_unique(array_filter([
            $unquotedKeyword,
            $search,
        ], fn($candidate) => $candidate !== '')));
        // For Arabic text, LIKE on verses.keyword / verses.description should use the
        // normalized form (diacritics stripped) to match how data is stored.
        $likePattern = $isArabic ? ('%' . $search . '%') : $rawPattern;

        // ── Verse match closure ────────────────────────────────────────────────────────
        // Used in both whereHas('verses') [filter] and with(['verses']) [eager load].
        // TOPIC   → search verses.keyword / verses.description only
        // Arabic  → fulltext MATCH on verses.search_title
        // Other   → EXISTS on verse_translations (locale+title LIKE)
        $verseCondition = function ($q) use ($locale, $isTopic, $rawKeyword, $rawPattern, $likePattern, $topicKeywordCandidates, $isArabic, $explicitTarget, $search, $searchTokens, $allowContainedWordMatches, $subType, $tokenVariantGroups) {
            if (!empty($explicitTarget)) {
                $q->where('verses.verse_number', (int) $explicitTarget['verse_number']);
                return;
            }

            if ($isTopic) {
                if (empty($topicKeywordCandidates)) {
                    $q->whereRaw('1 = 0');
                    return;
                }

                $q->where(function ($topicQuery) use ($topicKeywordCandidates) {
                    foreach (['keyword', 'description'] as $column) {
                        $topicQuery->orWhere(function ($fieldQuery) use ($column, $topicKeywordCandidates) {
                            foreach ($topicKeywordCandidates as $index => $candidate) {
                                if ($index === 0) {
                                    $fieldQuery->where('verses.' . $column, 'LIKE', '%' . $candidate . '%');
                                } else {
                                    $fieldQuery->orWhere('verses.' . $column, 'LIKE', '%' . $candidate . '%');
                                }
                            }
                        });
                    }
                });

                return;
            }

            if ($isArabic) {
                $q->where(function ($inner) use ($search, $rawPattern, $searchTokens, $allowContainedWordMatches, $subType, $tokenVariantGroups) {
                    $inner->where('verses.search_title', 'LIKE', '%' . $search . '%')
                        ->orWhereHas('translations', function ($t) use ($rawPattern) {
                            $t->where('locale', 'ar')->where('title', 'LIKE', $rawPattern);
                        });

                    if ($allowContainedWordMatches && !empty($searchTokens)) {
                        if ($subType === 'VERSE' && !empty($tokenVariantGroups)) {
                            $inner->orWhere(function ($allTokensQ) use ($tokenVariantGroups) {
                                foreach ($tokenVariantGroups as $variants) {
                                    $allTokensQ->where(function ($oneTokenQ) use ($variants) {
                                        foreach ((array) $variants as $idx => $variant) {
                                            $pattern = '%' . (string) $variant . '%';
                                            if ($idx === 0) {
                                                $oneTokenQ->where('verses.search_title', 'LIKE', $pattern);
                                            } else {
                                                $oneTokenQ->orWhere('verses.search_title', 'LIKE', $pattern);
                                            }
                                        }
                                    });
                                }
                            });
                        } else {
                            foreach (array_slice($searchTokens, 0, 8) as $token) {
                                $inner->orWhere('verses.search_title', 'LIKE', '%' . $token . '%');
                            }
                        }
                    }
                });
            } else {
                $q->where(function ($inner) use ($locale, $rawKeyword, $rawPattern, $allowContainedWordMatches) {
                    $inner->whereHas(
                        'translations',
                        fn($t) =>
                        $t->where('locale', $locale)->where(
                            'title',
                            $allowContainedWordMatches ? 'LIKE' : '=',
                            $allowContainedWordMatches ? $rawPattern : $rawKeyword
                        )
                    );
                });
            }
        };

        // ── Main chapter query ─────────────────────────────────────────────────────────
        $mainQuery = Chapter::select(['chapters.id', 'chapters.image'])
            ->with(['translations' => function ($q) use ($preferredLocales) {
                $q->whereIn('locale', $preferredLocales);
            }])
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0);

        if ($isChapter) {
            // Filter chapters by title
            if ($isArabic) {
                $mainQuery->where(function ($q) use ($search, $rawPattern) {
                    $q->where('chapters.search_title', 'LIKE', '%' . $search . '%')
                        ->orWhereHas('translations', function ($t) use ($rawPattern) {
                            $t->where('locale', 'ar')->where('title', 'LIKE', $rawPattern);
                        });
                });
                // Exact phrase match first
                $mainQuery->orderByRaw("CASE WHEN chapters.search_title = ? THEN 0 WHEN chapters.search_title LIKE ? THEN 1 ELSE 2 END", [$search, '%' . $search . '%']);
            } else {
                $mainQuery->whereHas(
                    'translations',
                    fn($t) =>
                    $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
                );
                // Exact match first — via correlated EXISTS on chapter_translations
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM chapter_translations
                        WHERE chapter_translations.chapter_id = chapters.id
                          AND chapter_translations.locale = ?
                          AND chapter_translations.title = ?
                    ) THEN 0 ELSE 1 END",
                    [$locale, $request->keyword]
                );
            }
            // CHAPTER mode: eager-load verses filtered by the same verse search condition.
            $mainQuery->with(['verses' => function ($q) use ($locale, $rawPattern, $likePattern, $isArabic, $isTopic, $search, $preferredLocales, $searchTokens, $allowContainedWordMatches, $subType, $tokenVariantGroups) {
                if ($isArabic) {
                    $q->where(function ($inner) use ($search, $rawPattern, $searchTokens, $allowContainedWordMatches, $subType, $tokenVariantGroups) {
                        $inner->where('verses.search_title', 'LIKE', '%' . $search . '%')
                            ->orWhereHas('translations', function ($t) use ($rawPattern) {
                                $t->where('locale', 'ar')->where('title', 'LIKE', $rawPattern);
                            });

                        if ($allowContainedWordMatches && !empty($searchTokens)) {
                            if ($subType === 'VERSE' && !empty($tokenVariantGroups)) {
                                $inner->orWhere(function ($allTokensQ) use ($tokenVariantGroups) {
                                    foreach ($tokenVariantGroups as $variants) {
                                        $allTokensQ->where(function ($oneTokenQ) use ($variants) {
                                            foreach ((array) $variants as $idx => $variant) {
                                                $pattern = '%' . (string) $variant . '%';
                                                if ($idx === 0) {
                                                    $oneTokenQ->where('verses.search_title', 'LIKE', $pattern);
                                                } else {
                                                    $oneTokenQ->orWhere('verses.search_title', 'LIKE', $pattern);
                                                }
                                            }
                                        });
                                    }
                                });
                            } else {
                                foreach (array_slice($searchTokens, 0, 8) as $token) {
                                    $inner->orWhere('verses.search_title', 'LIKE', '%' . $token . '%');
                                }
                            }
                        }
                    });
                } else {
                    $q->where(function ($inner) use ($locale, $rawPattern) {
                        $inner->whereHas(
                            'translations',
                            fn($t) => $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern)
                        );
                    });
                }
                if ($isTopic) {
                    $q->orWhere('verses.keyword', 'LIKE', $likePattern)
                        ->orWhere('verses.description', 'LIKE', $likePattern);
                }
                $q->with(['translations' => function ($t) use ($preferredLocales) {
                    $t->whereIn('locale', $preferredLocales);
                }])->orderBy('verse_number', 'ASC');
            }]);
        } else {
            // VERSE / TOPIC mode — filter chapters to those that have at least one matching verse
            if (!empty($explicitTarget)) {
                $mainQuery->where('chapters.id', (int) $explicitTarget['chapter_id']);
            }

            $mainQuery->whereHas('verses', $verseCondition);

            // Exact verse match sorts first
            if (!empty($explicitTarget)) {
                $mainQuery->orderByRaw('CASE WHEN chapters.id = ? THEN 0 ELSE 1 END', [(int) $explicitTarget['chapter_id']]);
            } elseif ($isArabic && !$isTopic) {
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM verses
                        WHERE verses.chapter_id = chapters.id
                          AND verses.search_title = ?
                    ) THEN 0
                    WHEN EXISTS(
                        SELECT 1 FROM verses
                        WHERE verses.chapter_id = chapters.id
                          AND (
                              verses.search_title LIKE ?
                              OR verses.search_title LIKE ?
                              OR verses.search_title LIKE ?
                          )
                    ) THEN 1
                    WHEN EXISTS(
                        SELECT 1 FROM verses
                        WHERE verses.chapter_id = chapters.id
                          AND verses.search_title LIKE ?
                    ) THEN 2 ELSE 3 END",
                    [$search, $search . ' %', '% ' . $search, '% ' . $search . ' %', '%' . $search . '%']
                );
            } elseif (!$isTopic) {
                $mainQuery->orderByRaw(
                    "CASE WHEN EXISTS(
                        SELECT 1 FROM verse_translations vt
                        INNER JOIN verses v ON v.id = vt.verse_id
                        WHERE v.chapter_id = chapters.id
                          AND vt.locale = ?
                          AND vt.title = ?
                    ) THEN 0 ELSE 1 END",
                    [$locale, $request->keyword]
                );
            }
            // Eager-load matching verses with their translations.
            $mainQuery->with(['verses' => function ($q) use ($verseCondition, $explicitTarget, $preferredLocales) {
                $verseCondition($q);
                $q->with(['translations' => function ($t) use ($preferredLocales) {
                    $t->whereIn('locale', $preferredLocales);
                }])->orderBy('verse_number', 'ASC');

                if (!empty($explicitTarget)) {
                    $q->orderByRaw('CASE WHEN verses.verse_number = ? THEN 0 ELSE 1 END', [(int) $explicitTarget['verse_number']]);
                }
            }]);
        }

        // Correlated COUNT — unaffected by absence of leftJoin, counts all verses per chapter
        $mainQuery->withCount('verses');
        $mainQuery->orderBy('chapters.id', 'ASC');

        // Cap at 20 matching verses per chapter for search result previews.
        // Note: Eloquent's limit() on eager loads is global (not per-model), so we truncate
        // here in PHP. DB load is fast (FULLTEXT indexed); the win is in serialization & payload.
        $result = $mainQuery->paginate(5);

        if (count($result->items()) === 0 && $isArabic && !$isChapter && !$isTopic && $allowContainedWordMatches && !empty($tokenVariantGroups)) {
            return $this->phpArabicTokenPresenceFallback($request, $locale, $tokenVariantGroups, $search);
        }

        // Exact-only fallback for Arabic phrases: SQL collation/storage differences can miss
        // valid verses, so run a normalized PHP containment pass (still exact phrase only).
        if (count($result->items()) === 0 && $isArabic && !$isChapter && !$isTopic) {
            return $this->phpNormalizedArabicExactVerseFallback($request, $locale, $search, $searchTokens);
        }

        if ($isArabic && !$isChapter && !$isTopic && !$allowContainedWordMatches && !$this->hasAnyArabicExactVerseMatch($result->items(), $search, $locale)) {
            return $this->phpNormalizedArabicExactVerseFallback($request, $locale, $search, $searchTokens);
        }

        $result->setCollection(
            $result->getCollection()->map(function ($chapter) use ($locale, $search, $searchTokens, $isArabic, $request, $subType) {
                $chapterTitle = $chapter->translations->firstWhere('locale', $locale)?->title
                    ?? $chapter->translations->firstWhere('locale', 'ar')?->title
                    ?? '';

                $previewVerses = $this->rankVersesForSearch(
                    $chapter->verses,
                    $locale,
                    $isArabic ? $search : trim((string) $request->keyword),
                    $searchTokens,
                    $isArabic,
                    $subType
                )->take(20)->values();

                return [
                    'id'           => (int) $chapter->id,
                    'title'        => (string) $chapterTitle,
                    'image'        => (string) $chapter->image,
                    'verses_count' => (int) $chapter->verses_count,
                    // Use resolve() directly — avoids a JSON encode+decode cycle compared to
                    // response()->getData(true), while preserving the same {"data":[...]} envelope.
                    'verses'       => VerseResource::collection($previewVerses)->resolve(),
                ];
            })->filter(function ($chapter) use ($isChapter) {
                $versesPayload = $chapter['verses'] ?? [];
                $versesData = is_array($versesPayload) && array_key_exists('data', $versesPayload)
                    ? $versesPayload['data']
                    : $versesPayload;

                return $isChapter || (is_array($versesData) && count($versesData) > 0);
            })->values()
        );

        if (
            $result->getCollection()->count() === 0
            && $isArabic
            && !$isChapter
            && !$isTopic
            && $allowContainedWordMatches
            && !empty($tokenVariantGroups)
        ) {
            return $this->phpArabicTokenPresenceFallback($request, $locale, $tokenVariantGroups, $search);
        }

        return $result;
    }

    protected function phpArabicTokenPresenceFallback(Request $request, string $locale, array $tokenVariantGroups, string $normalizedSearch)
    {
        if (empty($tokenVariantGroups)) {
            return Chapter::whereRaw('1=0')->paginate(5);
        }

        $verseQuery = DB::table('verses')
            ->join('chapters', 'chapters.id', '=', 'verses.chapter_id')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0)
            ->where('verses.status', 1);

        foreach ($tokenVariantGroups as $variants) {
            $verseQuery->where(function ($oneTokenQ) use ($variants) {
                foreach ((array) $variants as $idx => $variant) {
                    $pattern = '%' . (string) $variant . '%';
                    if ($idx === 0) {
                        $oneTokenQ->where('verses.search_title', 'LIKE', $pattern);
                    } else {
                        $oneTokenQ->orWhere('verses.search_title', 'LIKE', $pattern);
                    }
                }
            });
        }

        $verseIds = $verseQuery
            ->distinct()
            ->limit(4000)
            ->pluck('verses.id')
            ->map(fn($id) => (int) $id)
            ->all();

        if (empty($verseIds)) {
            return Chapter::whereRaw('1=0')->paginate(5);
        }

        return $this->buildLeanQuranResultFromVerseIds(
            $verseIds,
            $locale,
            (int) ($request->page ?? 1),
            $normalizedSearch
        );
    }

    protected function phpNormalizedArabicExactVerseFallback(Request $request, string $locale, string $normalizedSearch, array $searchTokens, bool $preferTokenFirst = false)
    {
        $normalizedSearch = $this->normalizeArabicForSearch($normalizedSearch);
        $compactNormalizedSearch = $this->compactArabicForSearch($normalizedSearch);
        $cacheKey = 'quran_php_norm_exact_v8_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5($normalizedSearch . ($request->page ?? 1));
        $matchingVerseIds = [];
        // Avoid caching non-empty paginator objects (heavy serialization on Redis).

        if ($normalizedSearch === '') {
            $empty = Chapter::whereRaw('1=0')->paginate(5);
            Cache::put($cacheKey, $empty, now()->addMinute());
            return $empty;
        }

        if (mb_strlen($compactNormalizedSearch, 'UTF-8') <= 3) {
            DB::table('verses')
                ->where('status', 1)
                ->select(['id', 'search_title'])
                ->chunkById(1000, function ($rows) use ($normalizedSearch, &$matchingVerseIds) {
                    foreach ($rows as $row) {
                        if ($this->normalizeArabicForSearch((string) $row->search_title) === $normalizedSearch) {
                            $matchingVerseIds[] = (int) $row->id;
                        }
                    }
                });

            return $this->buildLeanQuranResultFromVerseIds(
                $matchingVerseIds,
                $locale,
                (int) ($request->page ?? 1),
                $normalizedSearch
            );
        }

        // Match only the literal normalized phrase or its whitespace-free form.
        $likeVerseRows = DB::table('verses')
            ->where('status', 1)
            ->where(function ($q) use ($normalizedSearch, $compactNormalizedSearch) {
                $q->where('search_title', 'LIKE', '%' . $normalizedSearch . '%');

                if ($compactNormalizedSearch !== '') {
                    $q->orWhereRaw('REPLACE(search_title, " ", "") LIKE ?', ['%' . $compactNormalizedSearch . '%']);
                }
            })
            ->limit(2000)
            ->get(['id', 'search_title']);

        $likeVerseIds = $likeVerseRows
            ->filter(function ($row) use ($normalizedSearch, $compactNormalizedSearch) {
                return $this->arabicPhraseContains(
                    $this->normalizeArabicForSearch((string) $row->search_title),
                    $normalizedSearch,
                    $compactNormalizedSearch
                );
            })
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->all();

        if (!empty($likeVerseIds)) {
            $matchingVerseIds = array_values(array_unique(array_merge($matchingVerseIds, $likeVerseIds)));
        }

        // Optional deep fallback: accurate but slower on large datasets.
        $allowDeepPhpFallback = (bool) config('services.elasticsearch.deep_php_fallback', env('QURAN_DEEP_PHP_FALLBACK', true));
        if (empty($matchingVerseIds) && $allowDeepPhpFallback) {
            $tokenPrefilter = '';
            foreach ($searchTokens as $token) {
                $normalizedToken = $this->normalizeArabicForSearch((string) $token);
                if (mb_strlen($normalizedToken) >= 2) {
                    $tokenPrefilter = $normalizedToken;
                    break;
                }
            }

            $candidateQuery = DB::table('verses')
                ->select(['id', 'search_title'])
                ->where('status', 1)
                ->orderBy('id');

            if ($tokenPrefilter !== '') {
                $candidateQuery->where('search_title', 'LIKE', '%' . $tokenPrefilter . '%');
            }

            $candidateQuery->chunk(1000, function ($rows) use ($normalizedSearch, $compactNormalizedSearch, &$matchingVerseIds) {
                foreach ($rows as $row) {
                    $normalizedTitle = $this->normalizeArabicForSearch((string) $row->search_title);
                    if ($normalizedTitle === '' || $normalizedSearch === '') {
                        continue;
                    }

                    if ($this->arabicPhraseContains($normalizedTitle, $normalizedSearch, $compactNormalizedSearch)) {
                        $matchingVerseIds[] = (int) $row->id;
                    }
                }
            });

            $matchingVerseIds = array_values(array_unique($matchingVerseIds));
        }

        if (empty($matchingVerseIds)) {
            $empty = Chapter::whereRaw('1=0')->paginate(5);
            Cache::put($cacheKey, $empty, now()->addMinute());
            return $empty;
        }

        $result = $this->buildLeanQuranResultFromVerseIds($matchingVerseIds, $locale, (int) ($request->page ?? 1), $normalizedSearch);

        return $result;
    }

    protected function searchVersesFromElastic(Request $request, string $locale, string $normalizedSearch)
    {
        $host = rtrim((string) config('services.elasticsearch.host', env('ELASTICSEARCH_HOST', '')), '/');
        $index = (string) config('services.elasticsearch.quran_verses_index', env('ELASTICSEARCH_QURAN_VERSES_INDEX', 'verses'));
        $enabled = (bool) config('services.elasticsearch.enabled', env('ELASTICSEARCH_ENABLED', false));
        $subType = $this->normalizeQuranSubType($request->input('sub_type'));
        $isVerse = ($subType === 'VERSE');

        // Circuit breaker: if ES recently failed, skip network call briefly.
        $unavailableKey = 'quran_es_unavailable_v1';
        if (Cache::has($unavailableKey)) {
            return null;
        }

        if (!$enabled || $host === '' || $index === '' || $normalizedSearch === '') {
            return null;
        }

        $cacheKey = 'quran_es_exact_v2_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5($subType . '_' . $normalizedSearch . '_' . ($request->page ?? 1));
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $payload = [
            'size' => 200,
            '_source' => ['id', 'chapter_id', 'verse_number'],
            'query' => $isVerse
                ? ['match_phrase' => ['search_title' => $normalizedSearch]]
                : [
                    'bool' => [
                        'should' => [
                            ['match_phrase' => ['search_title' => $normalizedSearch]],
                            ['match' => ['search_title' => ['query' => $normalizedSearch, 'operator' => 'and']]],
                        ],
                        'minimum_should_match' => 1,
                    ],
                ],
        ];

        try {
            $configuredTimeout = (float) config('services.elasticsearch.timeout', 2);
            $effectiveTimeout = max(1, (int) ceil(min(1.0, $configuredTimeout)));

            $response = $this->elasticHttpRequest($effectiveTimeout)
                ->post($host . '/' . $index . '/_search', $payload);

            if (!$response->successful()) {
                Cache::put($unavailableKey, 1, now()->addSeconds(45));
                return null;
            }

            $hits = $response->json('hits.hits', []);
            if (!is_array($hits) || empty($hits)) {
                $empty = Chapter::whereRaw('1=0')->paginate(5);
                Cache::put($cacheKey, $empty, now()->addMinute());
                return $empty;
            }

            $verseIds = [];
            foreach ($hits as $hit) {
                $sourceId = $hit['_source']['id'] ?? null;
                $docId = $hit['_id'] ?? null;
                $id = is_numeric($sourceId) ? (int) $sourceId : (is_numeric($docId) ? (int) $docId : null);
                if ($id !== null) {
                    $verseIds[] = $id;
                }
            }

            $verseIds = array_values(array_unique($verseIds));
            if (empty($verseIds)) {
                $empty = Chapter::whereRaw('1=0')->paginate(5);
                Cache::put($cacheKey, $empty, now()->addMinute());
                return $empty;
            }

            $result = $this->buildQuranResultFromVerseIds($verseIds, $locale, (int) ($request->page ?? 1));
            Cache::put($cacheKey, $result, now()->addMinutes(10));
            return $result;
        } catch (\Throwable $e) {
            Cache::put($unavailableKey, 1, now()->addSeconds(45));
            return null;
        }
    }

    protected function elasticHttpRequest(int $timeout): PendingRequest
    {
        $request = Http::timeout($timeout)->acceptJson();

        if (!(bool) config('services.elasticsearch.verify_ssl', true)) {
            $request = $request->withoutVerifying();
        }

        $username = (string) config('services.elasticsearch.username', '');
        if ($username !== '') {
            $request = $request->withBasicAuth(
                $username,
                (string) config('services.elasticsearch.password', '')
            );
        }

        return $request;
    }

    protected function buildQuranResultFromVerseIds(array $verseIds, string $locale, int $page = 1, ?string $normalizedSearch = null)
    {
        return $this->buildLeanQuranResultFromVerseIds($verseIds, $locale, $page, $normalizedSearch);
    }

    protected function buildLeanQuranResultFromVerseIds(array $verseIds, string $locale, int $page = 1, ?string $normalizedSearch = null)
    {
        $verseIds = array_values(array_unique(array_map('intval', $verseIds)));
        if (empty($verseIds)) {
            return Chapter::whereRaw('1=0')->paginate(5);
        }

        $chapterRowsAll = DB::table('chapters')
            ->leftJoin('chapter_translations as ct_locale', function ($join) use ($locale) {
                $join->on('ct_locale.chapter_id', '=', 'chapters.id')
                    ->where('ct_locale.locale', '=', $locale);
            })
            ->leftJoin('chapter_translations as ct_ar', function ($join) {
                $join->on('ct_ar.chapter_id', '=', 'chapters.id')
                    ->where('ct_ar.locale', '=', 'ar');
            })
            ->join('verses', 'verses.chapter_id', '=', 'chapters.id')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0)
            ->whereIn('verses.id', $verseIds)
            ->groupBy('chapters.id', 'chapters.image', 'ct_locale.title', 'ct_ar.title')
            ->orderBy('chapters.id', 'ASC')
            ->select([
                'chapters.id',
                'chapters.image',
                DB::raw('COALESCE(ct_locale.title, ct_ar.title, "") as chapter_title'),
                DB::raw('(SELECT COUNT(*) FROM verses v2 WHERE v2.chapter_id = chapters.id) as verses_count'),
            ])
            ->get();

        $totalChapters = $chapterRowsAll->count();
        if ($totalChapters === 0) {
            return Chapter::whereRaw('1=0')->paginate(5);
        }

        $chapterRows = $chapterRowsAll->forPage($page, 5)->values();
        $chapterIds = $chapterRows->pluck('id')->map(fn($id) => (int) $id)->all();
        if (empty($chapterIds)) {
            return new \Illuminate\Pagination\LengthAwarePaginator(
                collect(),
                $totalChapters,
                5,
                $page,
                ['path' => request()->url(), 'pageName' => 'page']
            );
        }

        $verseRows = DB::table('verses')
            ->leftJoin('verse_translations as vt_locale', function ($join) use ($locale) {
                $join->on('vt_locale.verse_id', '=', 'verses.id')
                    ->where('vt_locale.locale', '=', $locale);
            })
            ->leftJoin('verse_translations as vt_ar', function ($join) {
                $join->on('vt_ar.verse_id', '=', 'verses.id')
                    ->where('vt_ar.locale', '=', 'ar');
            })
            ->whereIn('verses.id', $verseIds)
            ->orderBy('verses.chapter_id', 'ASC')
            ->orderBy('verses.verse_number', 'ASC')
            ->select([
                'verses.id',
                'verses.chapter_id',
                'verses.verse_number',
                'verses.status',
                'verses.created_at',
                'verses.updated_at',
                'verses.description',
                'verses.keyword',
                DB::raw('COALESCE(vt_locale.title, vt_ar.title, "") as verse_title'),
                DB::raw('COALESCE(vt_ar.title, "") as ar_title'),
            ])
            ->get()
            ->groupBy('chapter_id');

        if ($normalizedSearch !== null && $normalizedSearch !== '') {
            $chapterRowsAll = $chapterRowsAll->sortByDesc(function ($chapter) use ($verseRows, $normalizedSearch) {
                return collect($verseRows->get($chapter->id, collect()))->max(function ($verse) use ($normalizedSearch) {
                    return $this->arabicVerseMatchRank((string) ($verse->ar_title ?? ''), $normalizedSearch);
                }) ?? 0;
            })->values();

            $chapterRows = $chapterRowsAll->forPage($page, 5)->values();
        }

        $items = collect($chapterRows)->map(function ($chapter) use ($verseRows, $normalizedSearch) {
            $chapterVerses = collect($verseRows->get($chapter->id, collect()))
                ->map(function ($verse) {
                    return [
                        'id' => (int) $verse->id,
                        'verse_title' => (string) $verse->verse_title,
                        'ar_title' => (string) $verse->ar_title,
                        'verse_number' => (int) $verse->verse_number,
                        'chapter_id' => (int) $verse->chapter_id,
                        'status' => (int) $verse->status,
                        'created_at' => (string) $verse->created_at,
                        'updated_at' => (string) $verse->updated_at,
                        'description' => (string) ($verse->description ?? ''),
                        'keyword' => (string) ($verse->keyword ?? ''),
                    ];
                })
                ->values()
                ->all();

            if ($normalizedSearch !== null && $normalizedSearch !== '') {
                $chapterVerses = collect($chapterVerses)->sortByDesc(function ($verse) use ($normalizedSearch) {
                    return $this->arabicVerseMatchRank($verse['ar_title'], $normalizedSearch);
                })->values()->take(20)->all();
            } else {
                $chapterVerses = array_slice($chapterVerses, 0, 20);
            }

            return [
                'id' => (int) $chapter->id,
                'title' => (string) $chapter->chapter_title,
                'image' => (string) $chapter->image,
                'verses_count' => (int) $chapter->verses_count,
                'verses' => $chapterVerses,
            ];
        })->filter(function ($chapter) {
            return !empty($chapter['verses']);
        })->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $items,
            $totalChapters,
            5,
            $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }

    protected function arabicVerseMatchRank(string $title, string $normalizedSearch): int
    {
        $normalizedTitle = $this->normalizeArabicForSearch($title);
        if ($normalizedSearch !== '' && $normalizedTitle === $normalizedSearch) {
            return 2;
        }

        return $this->arabicPhraseContains($normalizedTitle, $normalizedSearch) ? 1 : 0;
    }

    protected function hasAnyArabicExactVerseMatch(array $chapters, string $normalizedSearch, string $locale): bool
    {
        $normalizedSearch = $this->normalizeArabicForSearch($normalizedSearch);
        $compactNormalizedSearch = $this->compactArabicForSearch($normalizedSearch);
        if ($normalizedSearch === '') {
            return false;
        }

        foreach ($chapters as $chapter) {
            if (!isset($chapter->verses)) {
                continue;
            }

            foreach ($chapter->verses as $verse) {
                $title = $verse->translations->firstWhere('locale', 'ar')?->title
                    ?? $verse->translations->firstWhere('locale', $locale)?->title
                    ?? '';

                $candidate = (string) ($verse->search_title ?? '');
                if ($candidate === '') {
                    $candidate = $title;
                }

                if ($candidate !== '' && $this->arabicPhraseContains(
                    $this->normalizeArabicForSearch($candidate),
                    $normalizedSearch,
                    $compactNormalizedSearch
                )) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function fallbackSearchVerses(Request $request, string $locale, string $subType, string $search, string $rawPattern, string $likePattern, bool $isArabic, array $searchTokens = [])
    {
        $isChapter = ($subType === 'CHAPTER');
        $isTopic = ($subType === 'TOPIC');
        $isVerse = ($subType === 'VERSE');

        $verseLikeCondition = function ($q) use ($locale, $isArabic, $search, $rawPattern, $isTopic, $likePattern) {
            $q->where(function ($inner) use ($locale, $isArabic, $search, $rawPattern) {
                if ($isArabic) {
                    $inner->where('verses.search_title', 'LIKE', '%' . $search . '%');
                    $inner->orWhereHas('translations', function ($t) use ($rawPattern) {
                        $t->where('locale', 'ar')->where('title', 'LIKE', $rawPattern);
                    });
                }

                $inner->orWhereHas('translations', function ($t) use ($locale, $rawPattern) {
                    $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern);
                });
            });

            if ($isTopic) {
                $q->orWhere('verses.keyword', 'LIKE', $likePattern)
                    ->orWhere('verses.description', 'LIKE', $likePattern);
            }
        };

        $verseTokenCondition = function ($q) use ($searchTokens, $isVerse) {
            if ($isVerse) {
                return;
            }

            if (empty($searchTokens)) {
                return;
            }

            $q->where(function ($tokenQ) use ($searchTokens) {
                foreach (array_slice($searchTokens, 0, 8) as $token) {
                    $tokenQ->where('verses.search_title', 'LIKE', '%' . $token . '%');
                }
            });
        };

        $fallback = Chapter::select(['chapters.id', 'chapters.image'])
            ->with('translations')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0);

        if ($isChapter) {
            $fallback->where(function ($q) use ($locale, $isArabic, $search, $rawPattern, $searchTokens) {
                if ($isArabic) {
                    $q->where('chapters.search_title', 'LIKE', '%' . $search . '%');
                    $q->orWhereHas('translations', function ($t) use ($rawPattern) {
                        $t->where('locale', 'ar')->where('title', 'LIKE', $rawPattern);
                    });
                }

                $q->orWhereHas('translations', function ($t) use ($locale, $rawPattern) {
                    $t->where('locale', $locale)->where('title', 'LIKE', $rawPattern);
                });

                if ($isArabic && !empty($searchTokens)) {
                    $q->orWhere(function ($tokenQ) use ($searchTokens) {
                        foreach (array_slice($searchTokens, 0, 6) as $token) {
                            $tokenQ->where('chapters.search_title', 'LIKE', '%' . $token . '%');
                        }
                    });
                }
            });

            $fallback->with(['verses' => function ($q) use ($verseLikeCondition, $verseTokenCondition) {
                $q->where(function ($inner) use ($verseLikeCondition, $verseTokenCondition) {
                    $verseLikeCondition($inner);
                    $inner->orWhere(function ($orQ) use ($verseTokenCondition) {
                        $verseTokenCondition($orQ);
                    });
                });
                $q->with('translations')->orderBy('verse_number', 'ASC');
            }]);
        } else {
            $fallback->whereHas('verses', function ($q) use ($verseLikeCondition, $verseTokenCondition) {
                $q->where(function ($inner) use ($verseLikeCondition, $verseTokenCondition) {
                    $verseLikeCondition($inner);
                    $inner->orWhere(function ($orQ) use ($verseTokenCondition) {
                        $verseTokenCondition($orQ);
                    });
                });
            })
                ->with(['verses' => function ($q) use ($verseLikeCondition, $verseTokenCondition) {
                    $q->where(function ($inner) use ($verseLikeCondition, $verseTokenCondition) {
                        $verseLikeCondition($inner);
                        $inner->orWhere(function ($orQ) use ($verseTokenCondition) {
                            $verseTokenCondition($orQ);
                        });
                    });
                    $q->with('translations')->orderBy('verse_number', 'ASC');
                }]);
        }

        $fallback->withCount('verses')->orderBy('chapters.id', 'ASC');

        $fallbackResult = $fallback->paginate(5);

        // Final fallback: diacritics-insensitive PHP normalization against Arabic verse titles.
        // Trigger only when SQL fulltext + SQL LIKE pipelines both return no rows.
        if (count($fallbackResult->items()) === 0 && $isArabic && !$isChapter) {
            return $this->phpNormalizedArabicVerseFallback($request, $locale, $search, $searchTokens);
        }

        return $fallbackResult->through(function ($chapter) use ($locale, $search, $searchTokens, $isArabic, $request, $subType) {
            $chapterTitle = $chapter->translations->firstWhere('locale', $locale)?->title
                ?? $chapter->translations->firstWhere('locale', 'ar')?->title
                ?? '';

            $previewVerses = $this->rankVersesForSearch(
                $chapter->verses,
                $locale,
                $isArabic ? $search : trim((string) $request->keyword),
                $searchTokens,
                $isArabic,
                $subType
            )->values();

            return [
                'id'           => (int) $chapter->id,
                'title'        => (string) $chapterTitle,
                'image'        => (string) $chapter->image,
                'verses_count' => (int) $chapter->verses_count,
                'verses'       => VerseResource::collection($previewVerses)->response()->getData(true),
            ];
        });
    }

    protected function phpNormalizedArabicVerseFallback(Request $request, string $locale, string $normalizedSearch, array $searchTokens)
    {
        $cacheKey = 'quran_php_norm_fallback_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5($normalizedSearch . ($request->page ?? 1));
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $tokenSet = array_slice(array_values(array_unique($searchTokens)), 0, 10);
        $matchingVerseIds = [];

        DB::table('verse_translations')
            ->select(['verse_id', 'title'])
            ->where('locale', 'ar')
            ->orderBy('verse_id')
            ->chunk(1000, function ($rows) use ($normalizedSearch, $tokenSet, &$matchingVerseIds) {
                foreach ($rows as $row) {
                    $normalizedTitle = normalizedArabic((string) $row->title);
                    if ($normalizedTitle === '') {
                        continue;
                    }

                    $isMatch = str_contains($normalizedTitle, $normalizedSearch);
                    if (!$isMatch && !empty($tokenSet)) {
                        $matchedTokens = 0;
                        foreach ($tokenSet as $token) {
                            if (str_contains($normalizedTitle, $token)) {
                                $matchedTokens++;
                            }
                        }

                        $requiredMatches = max(3, (int) ceil(count($tokenSet) * 0.6));
                        $isMatch = $matchedTokens >= $requiredMatches;
                    }

                    if ($isMatch) {
                        $matchingVerseIds[] = (int) $row->verse_id;
                    }
                }
            });

        $matchingVerseIds = array_values(array_unique($matchingVerseIds));
        if (empty($matchingVerseIds)) {
            $empty = Chapter::whereRaw('1=0')->paginate(5);
            Cache::put($cacheKey, $empty, now()->addMinute());
            return $empty;
        }

        $result = Chapter::select(['chapters.id', 'chapters.image'])
            ->with('translations')
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0)
            ->whereHas('verses', function ($q) use ($matchingVerseIds) {
                $q->whereIn('verses.id', $matchingVerseIds);
            })
            ->with(['verses' => function ($q) use ($matchingVerseIds) {
                $q->whereIn('verses.id', $matchingVerseIds)
                    ->with('translations')
                    ->orderBy('verse_number', 'ASC');
            }])
            ->withCount('verses')
            ->orderBy('chapters.id', 'ASC')
            ->paginate(5)
            ->through(function ($chapter) use ($locale, $normalizedSearch, $searchTokens) {
                $chapterTitle = $chapter->translations->firstWhere('locale', $locale)?->title
                    ?? $chapter->translations->firstWhere('locale', 'ar')?->title
                    ?? '';

                $previewVerses = $this->rankVersesForSearch(
                    $chapter->verses,
                    $locale,
                    $normalizedSearch,
                    $searchTokens,
                    true,
                    'VERSE'
                )->values();

                return [
                    'id'           => (int) $chapter->id,
                    'title'        => (string) $chapterTitle,
                    'image'        => (string) $chapter->image,
                    'verses_count' => (int) $chapter->verses_count,
                    'verses'       => VerseResource::collection($previewVerses)->response()->getData(true),
                ];
            });

        Cache::put($cacheKey, $result, now()->addMinutes(30));
        return $result;
    }

    protected function rankVersesForSearch($verses, string $locale, string $query, array $tokens, bool $isArabic, string $subType = 'VERSE')
    {
        $queryPrepared = $isArabic ? $this->normalizeArabicForSearch($query) : mb_strtolower(trim($query), 'UTF-8');
        $queryLength = mb_strlen(preg_replace('/\s+/u', '', $queryPrepared) ?? '', 'UTF-8');
        $allowContainedWordMatches = $queryLength >= ($subType === 'VERSE' ? 4 : 3) || $subType === 'TOPIC';
        $tokenLimit = array_slice($tokens, 0, 12);
        $tokenVariantGroups = [];
        if ($isArabic && $allowContainedWordMatches && !empty($tokenLimit)) {
            foreach ($tokenLimit as $token) {
                $variants = $this->buildArabicTokenVariants((string) $token);
                if (!empty($variants)) {
                    $tokenVariantGroups[] = $variants;
                }
            }
        }
        $isVerseExactOnly = ($subType === 'VERSE');

        return collect($verses)
            ->map(function ($verse) use ($locale, $queryPrepared, $tokenLimit, $tokenVariantGroups, $isArabic, $allowContainedWordMatches, $subType) {
                if ($subType === 'TOPIC') {
                    $title = trim((string) ($verse->keyword ?? '') . ' ' . (string) ($verse->description ?? ''));
                } elseif ($isArabic) {
                    // For Arabic exact search, prefer indexed search_title to keep
                    // consistency with DB-side matching/fallback logic.
                    $title = (string) ($verse->search_title ?? '');
                    if ($title === '') {
                        $title = $verse->translations->firstWhere('locale', 'ar')?->title
                            ?? $verse->translations->firstWhere('locale', $locale)?->title
                            ?? '';
                    }
                } else {
                    $title = $verse->translations->firstWhere('locale', $locale)?->title
                        ?? $verse->translations->firstWhere('locale', 'ar')?->title
                        ?? '';
                }

                $titlePrepared = $isArabic
                    ? $this->normalizeArabicForSearch($title)
                    : mb_strtolower(trim($title), 'UTF-8');

                $score = 0;
                $matchedTokens = 0;
                $isExactTitle = ($queryPrepared !== '' && $titlePrepared === $queryPrepared);

                if ($isExactTitle) {
                    $score += 5000;
                }
                $containsPhrase = false;
                if ($allowContainedWordMatches) {
                    $containsPhrase = $isArabic
                        ? $this->arabicPhraseContains($titlePrepared, $queryPrepared)
                        : $this->containsWholeSearchPhrase($titlePrepared, $queryPrepared);
                }

                if ($containsPhrase) {
                    $score += 3000;
                }

                $containsWordFromQuery = false;
                if ($allowContainedWordMatches && !empty($tokenLimit)) {
                    if ($isArabic) {
                        $containsWordFromQuery = $this->containsArabicOrderedTokenSequence($titlePrepared, $tokenVariantGroups)
                            || $this->containsArabicAllTokenVariants($titlePrepared, $tokenVariantGroups);
                        if (!$containsWordFromQuery) {
                            $containsWordFromQuery = $this->containsArabicAllTokenSubstrings($titlePrepared, $tokenVariantGroups);
                        }
                    } else {
                        $allTokensMatched = true;
                        foreach ($tokenLimit as $token) {
                            $preparedToken = mb_strtolower(trim((string) $token), 'UTF-8');
                            $tokenMatched = $preparedToken !== '' && $this->containsWholeSearchPhrase($titlePrepared, $preparedToken);
                            if (!$tokenMatched) {
                                $allTokensMatched = false;
                                break;
                            }
                        }

                        $containsWordFromQuery = $allTokensMatched;
                    }
                }

                if ($containsWordFromQuery) {
                    $score += 1500;
                }

                return [
                    'verse' => $verse,
                    'score' => $score,
                    'is_exact_title' => $isExactTitle,
                    'contains_phrase' => $containsPhrase,
                    'contains_word_from_query' => $containsWordFromQuery,
                    'exact_phrase_rank' => $containsPhrase ? 1 : 0,
                    'matched_tokens' => $matchedTokens,
                    'token_count' => count($tokenLimit),
                    'verse_number' => (int) ($verse->verse_number ?? 0),
                ];
            })
            ->filter(function ($item) use ($isArabic, $isVerseExactOnly, $allowContainedWordMatches) {
                // For VERSE search: return only exact phrase matches
                if ($isVerseExactOnly) {
                    if (!$allowContainedWordMatches) {
                        // Short keywords are strict: exact verse text match only.
                        return $item['is_exact_title'];
                    }

                    // Length > 3: SQL already constrains verse relevance.
                    // Keep all SQL-matched verses here and use ranking only for ordering.
                    return true;
                }

                // For TOPIC search: return both exact and looser matches, ranked by score
                if ($isArabic) {
                    return $item['contains_phrase'];
                }

                return $item['contains_phrase'] || $item['score'] > 0;
            })
            ->sort(function ($a, $b) {
                if ($a['is_exact_title'] !== $b['is_exact_title']) {
                    return $b['is_exact_title'] <=> $a['is_exact_title'];
                }

                if ($a['exact_phrase_rank'] !== $b['exact_phrase_rank']) {
                    return $b['exact_phrase_rank'] <=> $a['exact_phrase_rank'];
                }

                if ($a['score'] === $b['score']) {
                    return $a['verse_number'] <=> $b['verse_number'];
                }

                return $b['score'] <=> $a['score'];
            })
            ->pluck('verse')
            ->values();
    }

    protected function parseArabicChapterVerseTarget(string $keyword): ?array
    {
        $keyword = trim($keyword);
        if ($keyword === '') {
            return null;
        }

        $pattern = '/^(.+?)\s*(?:رقم|اية|آية|الاية|الايه)\s*[:\-]?\s*([0-9٠-٩]+)$/u';
        if (!preg_match($pattern, $keyword, $matches)) {
            return null;
        }

        $chapterTitleRaw = trim((string) ($matches[1] ?? ''));
        $verseNumber = $this->toLatinDigits((string) ($matches[2] ?? ''));
        if ($chapterTitleRaw === '' || !ctype_digit($verseNumber)) {
            return null;
        }

        $verseNumber = (int) $verseNumber;
        if ($verseNumber <= 0) {
            return null;
        }

        $chapterNormalized = $this->normalizeArabicForSearch($chapterTitleRaw);
        if ($chapterNormalized === '') {
            return null;
        }

        $chapter = Chapter::query()
            ->select(['chapters.id'])
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0)
            ->where(function ($q) use ($chapterNormalized, $chapterTitleRaw) {
                $q->where('chapters.search_title', $chapterNormalized)
                    ->orWhereHas('translations', function ($t) use ($chapterTitleRaw) {
                        $t->where('locale', 'ar')->where('title', $chapterTitleRaw);
                    })
                    ->orWhereHas('translations', function ($t) use ($chapterTitleRaw) {
                        $t->where('locale', 'ar')->where('title', 'LIKE', '%' . $chapterTitleRaw . '%');
                    });
            })
            ->orderByRaw('CASE WHEN chapters.search_title = ? THEN 0 ELSE 1 END', [$chapterNormalized])
            ->first();

        if (!$chapter) {
            return null;
        }

        return [
            'chapter_id' => (int) $chapter->id,
            'verse_number' => $verseNumber,
        ];
    }

    protected function toLatinDigits(string $value): string
    {
        return strtr($value, [
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
        ]);
    }

    protected function normalizeArabicForSearch(string $value): string
    {
        $normalized = (string) $value;

        // Guard against malformed UTF-8 payloads coming from clients/terminals.
        if (!mb_check_encoding($normalized, 'UTF-8')) {
            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $normalized);
            if ($converted !== false) {
                $normalized = (string) $converted;
            }
        }

        // Normalize alef variants while retaining the yeh base of ئ.
        $normalized = str_replace(["\u{0622}", "\u{0623}", "\u{0625}", "\u{0671}"], "\u{0627}", $normalized);
        // Match legacy Quran indexes: ئ becomes ي and ة becomes ه.
        $normalized = str_replace("\u{0626}", "\u{064A}", $normalized);
        $normalized = str_replace("\u{0621}", "\u{0627}", $normalized);
        $normalized = str_replace("\u{0624}", "\u{0648}", $normalized);
        $normalized = str_replace("\u{0629}", "\u{0647}", $normalized);
        // Normalize alef maqsura to yeh for consistent comparisons.
        $normalized = str_replace("\u{0649}", "\u{064A}", $normalized);
        // Expand Allah ligature.
        $normalized = str_replace("\u{FDF2}", "\u{0627}\u{0644}\u{0644}\u{0647}", $normalized);

        // Remove Quranic annotations and tashkeel.
        $normalized = preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $normalized) ?? $normalized;
        // Remove tatweel and format chars.
        $normalized = str_replace("\u{0640}", '', (string) $normalized);
        $normalized = preg_replace('/\p{Cf}+/u', '', (string) $normalized) ?? $normalized;

        // Keep only letters/numbers/spaces.
        $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', '', (string) $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', (string) $normalized) ?? $normalized;
        // Some hamza folds can produce duplicated Alef (e.g., خاسئا -> خاساا).
        $normalized = preg_replace('/\x{0627}{2,}/u', 'ا', (string) $normalized) ?? $normalized;

        // Final fallback keeps older normalizer behavior if strict path collapses.
        if (trim((string) $normalized) === '') {
            $legacy = trim((string) normalizedArabic($value));
            if ($legacy !== '') {
                return $legacy;
            }
        }

        return trim((string) $normalized);
    }

    protected function compactArabicForSearch(string $value): string
    {
        $normalized = $this->normalizeArabicForSearch($value);
        return preg_replace('/\s+/u', '', $normalized) ?? '';
    }

    protected function arabicPhraseContains(string $haystackNormalized, string $needleNormalized, ?string $compactNeedle = null): bool
    {
        if ($haystackNormalized === '' || $needleNormalized === '') {
            return false;
        }

        if ($this->containsArabicPhraseWithRightBoundary($haystackNormalized, $needleNormalized)) {
            return true;
        }

        // Hamza-agnostic key comparison for legacy indexed shapes.
        $hamzaLooseHaystack = $this->hamzaLooseMatchKey($haystackNormalized);
        $hamzaLooseNeedle = $this->hamzaLooseMatchKey($needleNormalized);
        if (
            $hamzaLooseHaystack !== ''
            && $hamzaLooseNeedle !== ''
            && $this->containsArabicPhraseWithRightBoundary($hamzaLooseHaystack, $hamzaLooseNeedle)
        ) {
            return true;
        }

        // Backward-compatible loose path using legacy normalizer.
        $looseHaystack = trim((string) normalizedArabic($haystackNormalized));
        $looseNeedle = trim((string) normalizedArabic($needleNormalized));
        if ($looseHaystack === '' || $looseNeedle === '') {
            return false;
        }

        if ($this->containsArabicPhraseWithRightBoundary($looseHaystack, $looseNeedle)) {
            return true;
        }

        return false;
    }

    protected function hamzaLooseMatchKey(string $value): string
    {
        $v = $this->normalizeArabicForSearch($value);
        if ($v === '') {
            return '';
        }

        // Remove hamza-bearing codepoints entirely for tolerant containment.
        $v = str_replace(["\u{0621}", "\u{0624}", "\u{0626}"], '', $v);
        $v = preg_replace('/\x{0627}{2,}/u', "\x{0627}", (string) $v);
        $v = preg_replace('/\s+/u', ' ', (string) $v);

        return trim((string) $v);
    }

    protected function containsArabicPhraseWithRightBoundary(string $haystack, string $needle): bool
    {
        if ($haystack === '' || $needle === '') {
            return false;
        }

        if ($haystack === $needle) {
            return true;
        }

        $needleLength = mb_strlen($needle, 'UTF-8');
        $offset = 0;

        while (($position = mb_strpos($haystack, $needle, $offset, 'UTF-8')) !== false) {
            $endPosition = $position + $needleLength;
            $previousChar = $position > 0
                ? mb_substr($haystack, $position - 1, 1, 'UTF-8')
                : '';
            $nextChar = mb_substr($haystack, $endPosition, 1, 'UTF-8');

            if (($previousChar === '' || preg_match('/\s/u', $previousChar) === 1)
                && ($nextChar === '' || preg_match('/\s/u', $nextChar) === 1)
            ) {
                return true;
            }

            $offset = $position + 1;
        }

        return false;
    }

    protected function containsAnyArabicWordVariantWithLeftBoundary(string $haystack, array $variants): bool
    {
        if ($haystack === '' || empty($variants)) {
            return false;
        }

        foreach ($variants as $variant) {
            if ($this->containsArabicWordWithLeftBoundary($haystack, (string) $variant)) {
                return true;
            }
        }

        return false;
    }

    protected function containsArabicOrderedTokenSequence(string $haystack, array $tokenVariantGroups): bool
    {
        if ($haystack === '' || empty($tokenVariantGroups)) {
            return false;
        }

        $words = preg_split('/\s+/u', trim($haystack), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($words) || empty($words)) {
            return false;
        }

        $wordCount = count($words);
        $tokenCount = count($tokenVariantGroups);
        if ($tokenCount === 0 || $wordCount < $tokenCount) {
            return false;
        }

        for ($start = 0; $start <= ($wordCount - $tokenCount); $start++) {
            $matched = true;
            for ($idx = 0; $idx < $tokenCount; $idx++) {
                $word = (string) ($words[$start + $idx] ?? '');
                $variants = (array) ($tokenVariantGroups[$idx] ?? []);
                if ($word === '' || empty($variants)) {
                    $matched = false;
                    break;
                }

                $wordMatched = false;
                foreach ($variants as $variant) {
                    $variant = (string) $variant;
                    if ($variant === '') {
                        continue;
                    }

                    if (mb_substr($word, 0, mb_strlen($variant, 'UTF-8'), 'UTF-8') === $variant) {
                        $wordMatched = true;
                        break;
                    }
                }

                if (!$wordMatched) {
                    $matched = false;
                    break;
                }
            }

            if ($matched) {
                return true;
            }
        }

        return false;
    }

    protected function containsArabicAllTokenVariants(string $haystack, array $tokenVariantGroups): bool
    {
        if ($haystack === '' || empty($tokenVariantGroups)) {
            return false;
        }

        foreach ($tokenVariantGroups as $variants) {
            if (!$this->containsAnyArabicWordVariantWithLeftBoundary($haystack, (array) $variants)) {
                return false;
            }
        }

        return true;
    }

    protected function containsArabicAllTokenSubstrings(string $haystack, array $tokenVariantGroups): bool
    {
        if ($haystack === '' || empty($tokenVariantGroups)) {
            return false;
        }

        foreach ($tokenVariantGroups as $variants) {
            $matched = false;
            foreach ((array) $variants as $variant) {
                $variant = trim((string) $variant);
                if ($variant === '') {
                    continue;
                }

                if (mb_strpos($haystack, $variant, 0, 'UTF-8') !== false) {
                    $matched = true;
                    break;
                }
            }

            if (!$matched) {
                return false;
            }
        }

        return true;
    }

    protected function containsArabicWordWithLeftBoundary(string $haystack, string $needle): bool
    {
        $needle = trim($needle);
        if ($haystack === '' || $needle === '') {
            return false;
        }

        $needleLength = mb_strlen($needle, 'UTF-8');
        $offset = 0;

        while (($position = mb_strpos($haystack, $needle, $offset, 'UTF-8')) !== false) {
            $previousChar = $position > 0
                ? mb_substr($haystack, $position - 1, 1, 'UTF-8')
                : '';

            if ($previousChar === '' || preg_match('/\s/u', $previousChar) === 1) {
                return true;
            }

            $offset = $position + max(1, $needleLength);
        }

        return false;
    }

    protected function buildArabicTokenVariants(string $token): array
    {
        $token = $this->normalizeArabicForSearch($token);
        if ($token === '') {
            return [];
        }

        $variants = [$token];

        // Generic Arabic form tolerance: lam+definite-article forms (للـ...) can
        // correspond to the base definite-article form (الـ...).
        if (mb_substr($token, 0, 2, 'UTF-8') === 'لل' && mb_strlen($token, 'UTF-8') >= 3) {
            $variants[] = 'ال' . mb_substr($token, 1, null, 'UTF-8');
        }

        $firstChar = mb_substr($token, 0, 1, 'UTF-8');
        // Strip only safe one-letter prefixes; avoid stripping "ل" globally to
        // prevent over-broad matches from very short remnants.
        if (in_array($firstChar, ['و', 'ف', 'ب', 'ك'], true) && mb_strlen($token, 'UTF-8') >= 4) {
            $stripped = mb_substr($token, 1, null, 'UTF-8');
            if (mb_strlen($stripped, 'UTF-8') >= 3) {
                $variants[] = $stripped;
            }
        }

        foreach ($variants as $variant) {
            foreach ($this->quranDaggerAlefStoredForms((string) $variant) as $storedForm) {
                $variants[] = $storedForm;
            }
        }

        $variants = array_values(array_unique(array_filter($variants, function ($value) {
            return mb_strlen((string) $value, 'UTF-8') >= 2;
        })));

        return $variants;
    }

    /** @var array<string, string[]>|null */
    protected ?array $quranDaggerAlefLexicon = null;

    /**
     * Uthmani script writes many long vowels as a superscript (dagger) alef U+0670
     * (e.g. عِمۡرَٰنَ), which normalization drops, so search_title stores "عمرن" while
     * users type "عمران". Returns the stored forms for a token typed with a full alef.
     */
    protected function quranDaggerAlefStoredForms(string $token): array
    {
        if ($token === '' || mb_strpos($token, 'ا', 0, 'UTF-8') === false) {
            return [];
        }

        return $this->quranDaggerAlefLexicon()[$token] ?? [];
    }

    /**
     * Map of "typed with full alef" word form => stored (dagger-alef-dropped) forms,
     * built from the Arabic Quran text.
     *
     * @return array<string, string[]>
     */
    protected function quranDaggerAlefLexicon(): array
    {
        if ($this->quranDaggerAlefLexicon !== null) {
            return $this->quranDaggerAlefLexicon;
        }

        $cacheKey = 'quran_dagger_alef_lexicon_v1_qsv' . $this->quranSearchCacheVersion();

        try {
            $this->quranDaggerAlefLexicon = Cache::rememberForever($cacheKey, fn() => $this->buildQuranDaggerAlefLexicon());
        } catch (\Throwable $e) {
            $this->quranDaggerAlefLexicon = [];
        }

        return $this->quranDaggerAlefLexicon;
    }

    protected function buildQuranDaggerAlefLexicon(): array
    {
        $dagger = "\u{0670}";
        $prefixes = ['وال', 'فال', 'بال', 'كال', 'لل', 'ال', 'و', 'ف', 'ب', 'ل', 'ك'];
        $lexicon = [];

        $addPair = function (string $typed, string $stored) use (&$lexicon) {
            if ($typed === $stored || mb_strlen($typed, 'UTF-8') < 3 || mb_strlen($stored, 'UTF-8') < 3) {
                return;
            }
            $lexicon[$typed][$stored] = true;
        };

        DB::table('verse_translations')
            ->where('locale', 'ar')
            ->where('title', 'LIKE', '%' . $dagger . '%')
            ->select(['id', 'title'])
            ->orderBy('id')
            ->chunk(1000, function ($rows) use ($dagger, $prefixes, $addPair) {
                foreach ($rows as $row) {
                    $words = preg_split('/\s+/u', (string) $row->title, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                    foreach ($words as $word) {
                        if (mb_strpos($word, $dagger, 0, 'UTF-8') === false) {
                            continue;
                        }

                        $chars = mb_str_split($word, 1, 'UTF-8');
                        $positions = [];
                        $previousBase = '';
                        foreach ($chars as $index => $char) {
                            if ($char === $dagger) {
                                // Dagger alef over alef maqsura/yeh (عَلَىٰ، مُوسَىٰ) is not typed as "ا".
                                if (!in_array($previousBase, ["\u{0649}", "\u{064A}"], true)) {
                                    $positions[] = $index;
                                }
                                continue;
                            }
                            if (preg_match('/\p{Mn}/u', $char) !== 1) {
                                $previousBase = $char;
                            }
                        }

                        if (empty($positions)) {
                            continue;
                        }

                        $stored = $this->normalizeArabicForSearch($word);
                        if ($stored === '' || mb_strpos($stored, ' ', 0, 'UTF-8') !== false) {
                            continue;
                        }

                        // Users may write only some of the long vowels (السموات vs السماوات).
                        $positions = array_slice($positions, 0, 4);
                        $combinations = (1 << count($positions)) - 1;
                        for ($mask = 1; $mask <= $combinations; $mask++) {
                            $typedChars = $chars;
                            foreach ($positions as $bit => $position) {
                                if ($mask & (1 << $bit)) {
                                    $typedChars[$position] = 'ا';
                                }
                            }

                            $typed = $this->normalizeArabicForSearch(implode('', $typedChars));
                            if ($typed === '' || mb_strpos($typed, ' ', 0, 'UTF-8') !== false) {
                                continue;
                            }

                            $addPair($typed, $stored);

                            // Allow searching the bare word without attached prefixes (الرحمان -> رحمن).
                            foreach ($prefixes as $prefix) {
                                $prefixLength = mb_strlen($prefix, 'UTF-8');
                                if (
                                    mb_substr($typed, 0, $prefixLength, 'UTF-8') === $prefix
                                    && mb_substr($stored, 0, $prefixLength, 'UTF-8') === $prefix
                                ) {
                                    $addPair(
                                        mb_substr($typed, $prefixLength, null, 'UTF-8'),
                                        mb_substr($stored, $prefixLength, null, 'UTF-8')
                                    );
                                    break;
                                }
                            }
                        }
                    }
                }
            });

        return array_map('array_keys', $lexicon);
    }

    protected function containsWholeSearchPhrase(string $haystack, string $needle): bool
    {
        if ($haystack === '' || $needle === '') {
            return false;
        }

        $pattern = '/(?:^|[^\p{L}\p{N}])' . preg_quote($needle, '/') . '(?:$|[^\p{L}\p{N}])/u';
        return preg_match($pattern, $haystack) === 1;
    }

    protected function extractArabicSearchTokens(string $normalizedSearch): array
    {
        $tokens = preg_split('/\s+/u', trim($normalizedSearch), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens)) {
            return [];
        }

        return array_values(array_filter(array_unique($tokens), function ($token) {
            return mb_strlen($token, 'UTF-8') >= 2;
        }));
    }
}
