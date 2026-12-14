<?php

namespace App\Services\Concerns;

use Illuminate\Support\Facades\{Cache, DB};

trait ArabicSearch
{
    protected function cachedNormalizedSearchData(string $key, array $rows, callable $build): array
    {
        $fingerprint = hash('sha256', serialize($rows));
        $cached = Cache::get($key);
        if (is_array($cached) && ($cached['fingerprint'] ?? null) === $fingerprint) {
            return $cached['data'];
        }

        $data = $build($rows);
        Cache::put($key, ['fingerprint' => $fingerprint, 'data' => $data], now()->addMinutes(30));

        return $data;
    }

    protected function suggestArabicSearchWords(string $query): array
    {
        $normalized = $this->normalizeArabicForSearch($query);
        $length = mb_strlen($normalized, 'UTF-8');
        if ($length < 4 || $length > 40 || !preg_match('/^[\x{0621}-\x{064A}]+$/u', $normalized)) {
            return [];
        }

        $rows = DB::table('verse_translations as vt')
            ->join('verses', 'verses.id', '=', 'vt.verse_id')
            ->join('chapters', 'chapters.id', '=', 'verses.chapter_id')
            ->where('vt.locale', 'ar')
            ->where('verses.status', 1)
            ->where('chapters.status', 1)
            ->where('chapters.for_kids', 0)
            ->orderBy('vt.id')
            ->get(['vt.id', 'vt.title'])
            ->all();
        $vocabulary = $this->cachedNormalizedSearchData('quran_search_vocabulary_v1', $rows, function ($rows) {
            $wordsByLength = [];
            foreach ($rows as $row) {
                $words = preg_split('/\s+/u', (string) $row->title, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($words as $word) {
                    $candidate = $this->normalizeArabicForSearch($word);
                    $candidateLength = mb_strlen($candidate, 'UTF-8');
                    if ($candidateLength >= 4) {
                        $wordsByLength[$candidateLength][$candidate] = $wordsByLength[$candidateLength][$candidate] ?? $word;
                    }
                }
            }
            return $wordsByLength;
        });

        $suggestions = [];
        for ($candidateLength = max(4, $length - 1); $candidateLength <= $length + 1; $candidateLength++) {
            foreach ($vocabulary[$candidateLength] ?? [] as $candidate => $word) {
                if ($this->isSingleArabicEdit($normalized, (string) $candidate)) {
                    $suggestions[$candidate] = $word;
                }
            }
        }
        ksort($suggestions, SORT_STRING);
        return array_slice(array_values($suggestions), 0, 3);
    }

    protected function isSingleArabicEdit(string $first, string $second): bool
    {
        $firstChars = mb_str_split($first, 1, 'UTF-8');
        $secondChars = mb_str_split($second, 1, 'UTF-8');
        $firstLength = count($firstChars);
        $secondLength = count($secondChars);
        if (abs($firstLength - $secondLength) > 1 || $first === $second) {
            return false;
        }

        $i = 0;
        $j = 0;
        $edits = 0;
        while ($i < $firstLength && $j < $secondLength) {
            if ($firstChars[$i] === $secondChars[$j]) {
                $i++;
                $j++;
                continue;
            }
            if (++$edits > 1) {
                return false;
            }
            if ($firstLength >= $secondLength) {
                $i++;
            }
            if ($secondLength >= $firstLength) {
                $j++;
            }
        }

        return $edits + ($firstLength - $i) + ($secondLength - $j) === 1;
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

    protected function buildArabicTokenVariants(string $token, bool $includeIndefinite = false): array
    {
        $token = $this->normalizeArabicForSearch($token);
        if ($token === '') {
            return [];
        }

        $variants = [$token];

        if ($includeIndefinite && mb_substr($token, 0, 2, 'UTF-8') === 'ال' && mb_strlen($token, 'UTF-8') >= 5) {
            $variants[] = mb_substr($token, 2, null, 'UTF-8');
        }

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

        $cacheKey = 'quran_dagger_alef_lexicon_v2_qsv' . $this->quranSearchCacheVersion();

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
                        $previousBaseIndex = null;
                        foreach ($chars as $index => $char) {
                            if ($char === $dagger) {
                                $following = implode('', array_slice($chars, $index + 1));
                                if ($previousBase !== "\u{0649}"
                                    && ($previousBase !== "\u{064A}" || preg_match('/\p{L}/u', $following))) {
                                    $positions[] = [$index, $previousBase === "\u{0648}" ? $previousBaseIndex : null];
                                }
                                continue;
                            }
                            if (preg_match('/\p{Mn}/u', $char) !== 1) {
                                $previousBase = $char;
                                $previousBaseIndex = $index;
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
                            $wawPositions = [];
                            foreach ($positions as $bit => [$position, $wawPosition]) {
                                if ($mask & (1 << $bit)) {
                                    $typedChars[$position] = 'ا';
                                    if ($wawPosition !== null) {
                                        $wawPositions[] = $wawPosition;
                                    }
                                }
                            }

                            $typed = $this->normalizeArabicForSearch(implode('', $typedChars));
                            if ($typed === '' || mb_strpos($typed, ' ', 0, 'UTF-8') !== false) {
                                continue;
                            }

                            $typedForms = [$typed];
                            if (!empty($wawPositions)) {
                                foreach ($wawPositions as $wawPosition) {
                                    $typedChars[$wawPosition] = '';
                                }
                                $typedForms[] = $this->normalizeArabicForSearch(implode('', $typedChars));
                            }

                            foreach ($typedForms as $typedForm) {
                                $addPair($typedForm, $stored);
                                foreach ($prefixes as $prefix) {
                                    $prefixLength = mb_strlen($prefix, 'UTF-8');
                                    if (
                                        mb_substr($typedForm, 0, $prefixLength, 'UTF-8') === $prefix
                                        && mb_substr($stored, 0, $prefixLength, 'UTF-8') === $prefix
                                    ) {
                                        $addPair(
                                            mb_substr($typedForm, $prefixLength, null, 'UTF-8'),
                                            mb_substr($stored, $prefixLength, null, 'UTF-8')
                                        );
                                        break;
                                    }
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
