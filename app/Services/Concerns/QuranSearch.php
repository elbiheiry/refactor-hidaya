<?php

namespace App\Services\Concerns;

use App\Http\Resources\VerseResource;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\{Cache, DB};
use Modules\Quran\Entities\Chapter;

trait QuranSearch
{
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
        // Short Arabic ayah queries match complete normalized words, not substrings.
        $search       = $this->normalizeArabicForSearch((string) $request->keyword);
        $searchTokens = $this->extractArabicSearchTokens($search);
        $subType      = $this->normalizeQuranSubType($request->sub_type ?? null);
        if ($subType === 'VERSE' && $search === 'المص') {
            $matchingVerseIds = [];
            DB::table('verses')
                ->where('status', 1)
                ->select(['id', 'search_title'])
                ->chunkById(1000, function ($rows) use ($search, &$matchingVerseIds) {
                    foreach ($rows as $row) {
                        if (mb_strpos($this->normalizeArabicForSearch((string) $row->search_title), $search, 0, 'UTF-8') !== false) {
                            $matchingVerseIds[] = (int) $row->id;
                        }
                    }
                });

            return $this->buildLeanQuranResultFromVerseIds(
                $matchingVerseIds,
                $locale,
                (int) ($request->page ?? 1),
                $search
            );
        }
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
        $hasHamzaOnYeh = mb_strpos((string) $request->keyword, "\u{0626}", 0, 'UTF-8') !== false;

        // Special intent: "<chapter name> رقم <verse>" should resolve directly
        // to that chapter/verse instead of broad keyword matching.
        $explicitTarget = null;
        if (!$isChapter && !$isTopic && $isArabic) {
            $explicitTarget = $this->parseArabicChapterVerseTarget((string) $request->keyword);
        }

        // For Arabic VERSE exact search, rely on one deterministic normalized pipeline.
        // This avoids DB collation/orthography variance in mixed SQL conditions.
        if ($isArabic && !$isChapter && !$isTopic && empty($explicitTarget) && !$allowContainedWordMatches) {
            $pipelineCacheKey = 'quran_pipeline_exact_v7_' . $locale . '_qsv' . $this->quranSearchCacheVersion() . '_' . md5($search . ($request->page ?? 1));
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
        $normalizedTopicVerseIds = [];
        $exactTopicVerseIds = [];
        if ($isTopic && $rawKeyword !== '') {
            $rows = DB::table('verses')
                ->orderBy('id')
                ->get(['id', 'status', 'keyword', 'description'])
                ->all();
            $topicCacheKey = $isArabic ? 'quran_search_topics_v1' : 'quran_search_topics_lowercase_v1';
            $topics = $this->cachedNormalizedSearchData($topicCacheKey, $rows, function ($rows) use ($isArabic) {
                $prepare = fn($value) => $isArabic
                    ? $this->normalizeArabicForSearch((string) $value)
                    : mb_strtolower(trim((string) $value), 'UTF-8');
                return array_map(fn($row) => [
                    (int) $row->id,
                    (bool) $row->status,
                    $prepare($row->keyword),
                    $prepare($row->description),
                ], $rows);
            });
            $topicSearch = $isArabic ? $search : mb_strtolower($rawKeyword, 'UTF-8');
            foreach ($topics as [$id, $active, $keyword, $description]) {
                if ($isArabic && $active && (mb_strpos($keyword, $topicSearch, 0, 'UTF-8') !== false
                    || mb_strpos($description, $topicSearch, 0, 'UTF-8') !== false)) {
                    $normalizedTopicVerseIds[] = $id;
                }
                if ($this->containsWholeSearchPhrase($keyword, $topicSearch)
                    || $this->containsWholeSearchPhrase($description, $topicSearch)) {
                    $exactTopicVerseIds[] = $id;
                }
            }
        }
        // For Arabic text, LIKE on verses.keyword / verses.description should use the
        // normalized form (diacritics stripped) to match how data is stored.
        $likePattern = $isArabic ? ('%' . $search . '%') : $rawPattern;

        // ── Verse match closure ────────────────────────────────────────────────────────
        // Used in both whereHas('verses') [filter] and with(['verses']) [eager load].
        // TOPIC   → search verses.keyword / verses.description only
        // Arabic  → fulltext MATCH on verses.search_title
        // Other   → EXISTS on verse_translations (locale+title LIKE)
        $verseCondition = function ($q) use ($locale, $isTopic, $rawKeyword, $rawPattern, $likePattern, $topicKeywordCandidates, $normalizedTopicVerseIds, $isArabic, $explicitTarget, $search, $searchTokens, $allowContainedWordMatches, $subType, $tokenVariantGroups) {
            if (!empty($explicitTarget)) {
                $q->where('verses.verse_number', (int) $explicitTarget['verse_number']);
                return;
            }

            if ($isTopic) {
                if (empty($topicKeywordCandidates)) {
                    $q->whereRaw('1 = 0');
                    return;
                }

                $q->where(function ($topicQuery) use ($topicKeywordCandidates, $normalizedTopicVerseIds) {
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
                    if (!empty($normalizedTopicVerseIds)) {
                        $topicQuery->orWhereIn('verses.id', $normalizedTopicVerseIds);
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
                // Exact chapter names precede partial matches even when the index has padding or aliases.
                $mainQuery->orderByRaw(
                    "CASE WHEN TRIM(chapters.search_title) = ? OR EXISTS (
                        SELECT 1 FROM chapter_translations
                        WHERE chapter_translations.chapter_id = chapters.id
                          AND chapter_translations.locale = 'ar'
                          AND chapter_translations.title = ?
                    ) THEN 0 WHEN chapters.search_title LIKE ? THEN 1 ELSE 2 END",
                    [$search, $rawKeyword, '%' . $search . '%']
                );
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

        if ($isTopic) {
            $exactIds = array_fill_keys($exactTopicVerseIds, true);
            $exactChapters = [];
            $partialChapters = [];
            foreach ($mainQuery->get() as $chapter) {
                $chapterTitle = $chapter->translations->firstWhere('locale', $locale)?->title
                    ?? $chapter->translations->firstWhere('locale', 'ar')?->title
                    ?? '';
                $verses = $this->rankVersesForSearch(
                    $chapter->verses,
                    $locale,
                    $isArabic ? $search : $rawKeyword,
                    $searchTokens,
                    $isArabic,
                    $subType
                );
                [$exactVerses, $partialVerses] = $verses->partition(
                    fn($verse) => isset($exactIds[(int) $verse->id])
                );
                $exactVerses = $exactVerses->take(20);
                $partialVerses = $partialVerses->take(20 - $exactVerses->count());
                $makeChapter = fn($items) => [
                    'id' => (int) $chapter->id,
                    'title' => (string) $chapterTitle,
                    'image' => (string) $chapter->image,
                    'verses_count' => (int) $chapter->verses_count,
                    'verses' => VerseResource::collection($items->values())->resolve(),
                ];
                if ($exactVerses->isNotEmpty()) {
                    $exactChapters[] = $makeChapter($exactVerses);
                }
                if ($partialVerses->isNotEmpty()) {
                    $partialChapters[] = $makeChapter($partialVerses);
                }
            }
            $groups = collect(array_merge($exactChapters, $partialChapters));
            $page = max(1, (int) ($request->page ?? 1));
            return new LengthAwarePaginator(
                $groups->forPage($page, 5)->values(),
                $groups->count(),
                5,
                $page,
                ['path' => $request->url(), 'pageName' => 'page']
            );
        }

        // Cap at 20 matching verses per chapter for search result previews.
        // Note: Eloquent's limit() on eager loads is global (not per-model), so we truncate
        // here in PHP. DB load is fast (FULLTEXT indexed); the win is in serialization & payload.
        $result = $mainQuery->paginate(5);

        if (
            count($result->items()) === 0
            && $isArabic
            && !$isChapter
            && !$isTopic
            && $allowContainedWordMatches
            && !empty($tokenVariantGroups)
            && !$hasHamzaOnYeh
        ) {
            $tokenResult = $this->phpArabicTokenPresenceFallback($request, $locale, $tokenVariantGroups, $search);
            if ($this->hasSearchResults($tokenResult)) {
                return $tokenResult;
            }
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
            && !$hasHamzaOnYeh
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
            DB::table('verses')
                ->join('chapters', 'chapters.id', '=', 'verses.chapter_id')
                ->where('chapters.status', 1)
                ->where('chapters.for_kids', 0)
                ->where('verses.status', 1)
                ->select(['verses.id', 'verses.search_title'])
                ->chunkById(1000, function ($rows) use ($tokenVariantGroups, &$verseIds) {
                    foreach ($rows as $row) {
                        $title = $this->normalizeArabicForSearch((string) $row->search_title);
                        if ($this->containsArabicAllTokenSubstrings($title, $tokenVariantGroups)) {
                            $verseIds[] = (int) $row->id;
                            if (count($verseIds) >= 4000) {
                                return false;
                            }
                        }
                    }
                }, 'verses.id', 'id');
        }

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
            $rows = DB::table('verses')
                ->where('status', 1)
                ->orderBy('id')
                ->get(['id', 'search_title'])
                ->all();
            $titles = $this->cachedNormalizedSearchData('quran_search_exact_titles_v1', $rows, function ($rows) {
                $titles = [];
                foreach ($rows as $row) {
                    $titles[$this->normalizeArabicForSearch((string) $row->search_title)][] = (int) $row->id;
                }
                return $titles;
            });
            foreach ($titles as $title => $ids) {
                if ($this->containsWholeSearchPhrase((string) $title, $normalizedSearch)) {
                    array_push($matchingVerseIds, ...$ids);
                }
            }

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
            $candidateQuery = DB::table('verses')
                ->select(['id', 'search_title'])
                ->where('status', 1)
                ->orderBy('id');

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

            if (empty($matchingVerseIds) && mb_strpos((string) $request->keyword, "\u{0626}", 0, 'UTF-8') !== false) {
                DB::table('verse_translations as vt')
                    ->join('verses', 'verses.id', '=', 'vt.verse_id')
                    ->where('vt.locale', 'ar')
                    ->where('verses.status', 1)
                    ->where('vt.title', 'LIKE', "%\u{0640}\u{0654}%")
                    ->select(['vt.id', 'vt.verse_id', 'vt.title'])
                    ->chunkById(1000, function ($rows) use ($normalizedSearch, $compactNormalizedSearch, &$matchingVerseIds) {
                        foreach ($rows as $row) {
                            $title = (string) $row->title;
                            if (!str_contains($title, "\u{0640}\u{0654}")) {
                                continue;
                            }
                            $title = str_replace("\u{0640}\u{0654}", "\u{0626}", $title);
                            if ($this->arabicPhraseContains($this->normalizeArabicForSearch($title), $normalizedSearch, $compactNormalizedSearch)) {
                                $matchingVerseIds[] = (int) $row->verse_id;
                            }
                        }
                    }, 'vt.id', 'id');
                $matchingVerseIds = array_values(array_unique($matchingVerseIds));
            }
        }

        if (empty($matchingVerseIds)) {
            $empty = Chapter::whereRaw('1=0')->paginate(5);
            Cache::put($cacheKey, $empty, now()->addMinute());
            return $empty;
        }

        $result = $this->buildLeanQuranResultFromVerseIds($matchingVerseIds, $locale, (int) ($request->page ?? 1), $normalizedSearch);

        return $result;
    }
}
