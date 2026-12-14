<?php

namespace App\Services\Concerns;

use App\Http\Resources\VerseResource;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache, DB, Http};
use Modules\Quran\Entities\Chapter;

trait QuranSearchResults
{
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

        $matchRanks = [];
        $matchRank = function (string $title) use (&$matchRanks, $normalizedSearch): int {
            if (!array_key_exists($title, $matchRanks)) {
                $matchRanks[$title] = $this->arabicVerseMatchRank($title, $normalizedSearch ?? '');
            }

            return $matchRanks[$title];
        };

        if ($normalizedSearch !== null && $normalizedSearch !== '') {
            $chapterRowsAll = $chapterRowsAll->sortByDesc(function ($chapter) use ($verseRows, $matchRank) {
                return collect($verseRows->get($chapter->id, collect()))->max(function ($verse) use ($matchRank) {
                    return $matchRank((string) ($verse->ar_title ?? ''));
                }) ?? 0;
            })->values();

            $chapterRows = $chapterRowsAll->forPage($page, 5)->values();
        }

        $items = collect($chapterRows)->map(function ($chapter) use ($verseRows, $normalizedSearch, $matchRank) {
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
                $chapterVerses = collect($chapterVerses)->sortByDesc(function ($verse) use ($matchRank) {
                    return $matchRank($verse['ar_title']);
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
                $variants = $this->buildArabicTokenVariants((string) $token, $subType === 'VERSE');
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
            ->filter(function ($item) use ($isArabic, $isVerseExactOnly, $allowContainedWordMatches, $subType) {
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

                if ($subType === 'TOPIC') {
                    return true;
                }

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
}
