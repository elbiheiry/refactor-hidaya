<?php

namespace Tests\Feature;

use App\Services\CommonSearchService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Quran\Entities\Verse;
use Tests\CreatesApplication;

class QuranVerseSearchTest extends TestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Exercise the real queries without full-text migrations or a shared MySQL database.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
        ]);
        $this->app->setLocale('ar');

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->string('image')->default('');
            $table->string('search_title');
            $table->boolean('status')->default(true);
            $table->boolean('for_kids')->default(false);
            $table->timestamps();
        });
        Schema::create('verses', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('chapter_id');
            $table->unsignedInteger('verse_number');
            $table->text('search_title');
            $table->boolean('status')->default(true);
            $table->text('keyword')->default('');
            $table->text('description')->default('');
            $table->timestamps();
        });
        foreach (['chapter', 'verse'] as $entity) {
            Schema::create($entity . '_translations', function (Blueprint $table) use ($entity) {
                $table->id();
                $table->unsignedInteger($entity . '_id');
                $table->string('locale');
                $table->text('title');
                $table->timestamps();
            });
        }
    }

    /** @dataProvider shortArabicWordCases */
    public function test_short_queries_match_whole_words_in_ayahs_only(string $query): void
    {
        $this->addChapter([$query . 'ص', 'س' . $query]);
        $wordChapter = $this->addChapter([$query . ' تلك آيات', 'قبل ' . $query . ' بعد', 'قبل ' . $query]);
        $exactChapter = $this->addChapter([$query]);
        $result = $this->search($query);

        $this->assertSame(2, $result->total(), $query);
        $this->assertSame([$exactChapter, $wordChapter], array_column($result->items(), 'id'), $query);
        $this->assertSame([$query, $query . ' تلك آيات', 'قبل ' . $query . ' بعد', 'قبل ' . $query], $this->verseTitles($result), $query);
    }

    public static function shortArabicWordCases(): array
    {
        return [['ن'], ['طه'], ['الم'], ['الر'], ['إله']];
    }

    /** @dataProvider ticketVerseSearchCases */
    public function test_ticket_verse_search_finds_expected_ayah(string $query, string $title): void
    {
        $chapterId = $this->addChapter([$title]);
        $result = $this->search($query);

        $this->assertContains($chapterId, array_column($result->items(), 'id'), $query);
        $this->assertContains($title, $this->verseTitles($result), $query);
    }

    public static function ticketVerseSearchCases(): array
    {
        return [
            ['ونادوا يا مالك', 'وَنَادَوْا يَا مَالِكُ لِيَقْضِ عَلَيْنَا رَبُّكَ'],
            ['الصلاة', 'وَأَقِيمُوا الصَّلَاةَ'],
            ['الصلاة', 'وَأَقَامَ صَلَاةً'],
            ['غاف', 'غَافِرِ الذَّنْبِ'],
            ['فلق', 'قُلْ أَعُوذُ بِرَبِّ الْفَلَقِ'],
            ['أعجمي', 'أَأَعْجَمِيٌّ وَعَرَبِيٌّ'],
            ['آل', 'وَآلَ عِمْرَانَ عَلَى الْعَالَمِينَ'],
            ['فالتاليات ذكرا', 'فَالتَّالِيَاتِ ذِكْرًا'],
            ['وقالوا يا ويلنا هذا يوم الدين', 'وَقَالُوا يَا وَيْلَنَا هَذَا يَوْمُ الدِّينِ'],
        ];
    }

    public function test_ticket_search_returns_definite_and_indefinite_prayer_forms(): void
    {
        $definite = $this->addChapter(['وَأَقِيمُوا الصَّلَاةَ']);
        $indefinite = $this->addChapter(['وَأَقَامَ صَلَاةً']);
        DB::table('verses')->where('chapter_id', $definite)->update(['search_title' => 'واقيموا الصلاه']);
        DB::table('verses')->where('chapter_id', $indefinite)->update(['search_title' => 'واقام صلاه']);

        $result = $this->search('الصلاة');
        $this->assertSame([$definite, $indefinite], array_column($result->items(), 'id'));
    }

    /** @dataProvider uthmaniTicketSearchCases */
    public function test_ticket_search_matches_uthmani_index_spellings(string $query, string $title, string $index): void
    {
        $chapterId = $this->addChapter([$title]);
        DB::table('verses')->where('chapter_id', $chapterId)->update(['search_title' => $index]);

        $this->assertSame([$chapterId], array_column($this->search($query)->items(), 'id'));
    }

    public static function uthmaniTicketSearchCases(): array
    {
        return [
            ['ونادوا يا مالك', 'وَنَادَوۡاْ يَٰمَٰلِكُ لِيَقۡضِ عَلَيۡنَا رَبُّكَ', 'ونادوا يملك ليقض علينا ربك'],
            ['الصلاة', 'وَيُقِيمُونَ ٱلصَّلَوٰةَ', 'ويقيمون الصلوه'],
            ['فالتاليات ذكرا', 'فَٱلتَّٰلِيَٰتِ ذِكۡرًا', 'فالتليت ذكرا'],
            ['وقالوا يا ويلنا هذا يوم الدين', 'وَقَالُواْ يَٰوَيۡلَنَا هَٰذَا يَوۡمُ ٱلدِّينِ', 'وقالوا يويلنا هذا يوم الدين'],
        ];
    }

    public function test_joined_vocative_does_not_match_when_vocative_is_absent(): void
    {
        $this->addChapter(['وَنَادَوْا مَلِكًا']);

        $this->assertSame([], $this->searchResult('ونادوا يا مالك')['data']);
    }

    public function test_ticket_phrase_search_ranks_exact_before_similar(): void
    {
        $similar = $this->addChapter(['أَءِنَّا حَقًّا لَمَبْعُوثُونَ']);
        DB::table('verses')->where('chapter_id', $similar)->update(['search_title' => 'انا حقا لمبعوثون']);
        $exact = $this->addChapter(['أَءِنَّا لَمَبْعُوثُونَ']);
        DB::table('verses')->where('chapter_id', $exact)->update(['search_title' => 'انا لمبعوثون']);

        $result = $this->search('أءنا لمبعوثون');
        $this->assertSame([$exact, $similar], array_column($result->items(), 'id'));
    }

    public function test_short_queries_keep_exact_matches_across_pages_and_normalize_marks(): void
    {
        $wordChapter = $this->addChapter(['المص', 'الم في نص']);
        $expectedChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $expectedChapterIds[] = $this->addChapter(['الٓمٓ']);
        }

        $firstPage = $this->search('الٓمٓ');
        $secondPage = $this->search('الم', 2);

        $this->assertSame(7, $firstPage->total());
        $this->assertSame(array_slice($expectedChapterIds, 0, 5), array_column($firstPage->items(), 'id'));
        $this->assertSame(array_merge(array_slice($expectedChapterIds, 5), [$wordChapter]), array_column($secondPage->items(), 'id'));
        $this->assertSame(array_fill(0, 5, 'الٓمٓ'), $this->verseTitles($firstPage));
        $this->assertSame(['الٓمٓ', 'الم في نص'], $this->verseTitles($secondPage));
    }

    public function test_short_query_without_a_whole_word_match_returns_no_results(): void
    {
        $this->addChapter(['المص', 'بالر', 'الاله']);

        foreach (['الم', 'الر', 'إله'] as $query) {
            $result = $this->searchResult($query);

            $this->assertSame('true', $result['status']);
            $this->assertSame([], $result['data'], $query);
        }
    }

    /** @dataProvider singleLetterSurahCases */
    public function test_surah_search_ranks_exact_single_letter_names_before_partial_matches(string $query): void
    {
        $partialIds = [];
        for ($index = 0; $index < 6; $index++) {
            $chapterId = $this->addChapter(['نص']);
            DB::table('chapters')->where('id', $chapterId)->update(['search_title' => 'اسم ' . $query . ' آخر']);
            $partialIds[] = $chapterId;
        }
        $paddedId = $this->addChapter(['نص']);
        DB::table('chapters')->where('id', $paddedId)->update(['search_title' => ' ' . $query]);
        $translatedId = $this->addChapter(['نص']);
        DB::table('chapters')->where('id', $translatedId)->update(['search_title' => 'سورة ' . $query]);
        DB::table('chapter_translations')->where('chapter_id', $translatedId)->update(['title' => $query]);

        $firstPage = $this->searchResult($query, 1, 'CHAPTER')['data'];
        $secondPage = $this->searchResult($query, 2, 'CHAPTER')['data'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $firstPage);
        $this->assertInstanceOf(LengthAwarePaginator::class, $secondPage);
        $this->assertSame(8, $firstPage->total());
        $this->assertSame(array_merge([$paddedId, $translatedId], array_slice($partialIds, 0, 3)), array_column($firstPage->items(), 'id'));
        $this->assertSame(array_slice($partialIds, 3), array_column($secondPage->items(), 'id'));
    }

    public static function singleLetterSurahCases(): array
    {
        return [['ق'], ['ص']];
    }

    public function test_alif_lam_mim_sad_ranks_exact_ayah_before_partial_matches(): void
    {
        $query = 'المص';
        $partialIds = [];
        for ($index = 0; $index < 6; $index++) {
            $partialIds[] = $this->addChapter([$query . 'ص']);
        }
        $exactId = $this->addChapter([$query . 'ص', $query]);

        $firstPage = $this->search($query);
        $secondPage = $this->search($query, 2);

        $this->assertSame($exactId, $firstPage->items()[0]['id'], $query);
        $this->assertSame($query, $this->verseTitles($firstPage)[0], $query);
        $this->assertContains($partialIds[5], array_column($secondPage->items(), 'id'), $query);
    }

    public function test_short_translated_query_filters_before_paginating(): void
    {
        $this->addChapter(['abc in a longer verse']);
        $exactChapter = $this->addChapter(['abc']);

        $result = $this->search('abc');

        $this->assertSame(1, $result->total());
        $this->assertSame($exactChapter, $result->items()[0]['id']);
        $this->assertSame(['abc'], $this->verseTitles($result));
    }

    public function test_long_query_orders_exact_chapters_and_verses_before_partial_matches(): void
    {
        $partialChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $partialChapterIds[] = $this->addChapter(['المص في نص']);
        }
        $exactChapter = $this->addChapter(['المص في نص', 'المص']);

        $firstPage = $this->search('المص');
        $secondPage = $this->search('المص', 2);

        $this->assertSame(7, $firstPage->total());
        $this->assertSame(
            array_merge([$exactChapter], array_slice($partialChapterIds, 0, 4)),
            array_column($firstPage->items(), 'id')
        );
        $this->assertSame(['المص', 'المص في نص'], array_slice($this->verseTitles($firstPage), 0, 2));
        $this->assertSame(array_slice($partialChapterIds, 4), array_column($secondPage->items(), 'id'));
    }

    public function test_fallback_orders_exact_chapters_before_paginating(): void
    {
        $partialChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $partialChapterIds[] = $this->addChapter(['المص في نص']);
        }
        $exactChapter = $this->addChapter(['المص']);
        $verseIds = DB::table('verses')->pluck('id')->all();
        $service = new class extends CommonSearchService {
            public function resultsFromIds(array $ids, int $page): LengthAwarePaginator
            {
                return $this->buildLeanQuranResultFromVerseIds($ids, 'ar', $page, 'المص');
            }
        };

        $firstPage = $service->resultsFromIds($verseIds, 1);
        $secondPage = $service->resultsFromIds($verseIds, 2);
        $pastLastPage = $service->resultsFromIds($verseIds, 3);

        $this->assertSame($exactChapter, $firstPage->items()[0]['id']);
        $this->assertSame(array_slice($partialChapterIds, 4), array_column($secondPage->items(), 'id'));
        $this->assertSame([], $pastLastPage->items());
        $this->assertSame(7, $pastLastPage->total());
    }

    /** @dataProvider phraseSearchCases */
    public function test_complete_arabic_phrase_precedes_substrings_and_separate_tokens(string $query, string $markedQuery, string $phrase, array $partialTitles): void
    {
        $partialChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $partialChapterIds[] = $this->addChapter($partialTitles);
        }
        $phraseChapter = $this->addChapter([$partialTitles[0], $phrase]);

        foreach ([$query, $markedQuery] as $searchQuery) {
            $firstPage = $this->search($searchQuery);
            $secondPage = $this->search($searchQuery, 2);

            $this->assertSame(7, $firstPage->total());
            $this->assertSame(
                array_merge([$phraseChapter], array_slice($partialChapterIds, 0, 4)),
                array_column($firstPage->items(), 'id')
            );
            $this->assertSame($phrase, $this->verseTitles($firstPage)[0]);
            $this->assertSame(array_slice($partialChapterIds, 4), array_column($secondPage->items(), 'id'));
        }
    }

    /** @dataProvider phraseSearchCases */
    public function test_fallback_ranks_complete_phrase_matches_before_paginating(string $query, string $markedQuery, string $phrase, array $partialTitles): void
    {
        $partialChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $partialChapterIds[] = $this->addChapter($partialTitles);
        }
        $phraseChapter = $this->addChapter([$partialTitles[0], $phrase]);
        $completeChapter = $this->addChapter([$query]);
        $verseIds = DB::table('verses')->pluck('id')->all();
        $service = new class extends CommonSearchService {
            public function resultsFromIds(array $ids, int $page, string $query): LengthAwarePaginator
            {
                return $this->buildLeanQuranResultFromVerseIds($ids, 'ar', $page, $this->normalizeArabicForSearch($query));
            }
        };

        $firstPage = $service->resultsFromIds($verseIds, 1, $query);
        $secondPage = $service->resultsFromIds($verseIds, 2, $markedQuery);

        $this->assertSame(
            array_merge([$completeChapter, $phraseChapter], array_slice($partialChapterIds, 0, 3)),
            array_column($firstPage->items(), 'id')
        );
        $this->assertSame([$query, $phrase, $partialTitles[0]], array_slice($this->verseTitles($firstPage), 0, 3));
        $this->assertSame(array_slice($partialChapterIds, 3), array_column($secondPage->items(), 'id'));
        $this->assertSame(8, $firstPage->total());
    }

    public static function phraseSearchCases(): array
    {
        return [
            'مع الله' => ['مع الله', 'مَعَ اللَّهِ', 'االه مع الله بل اكثرهم لا يعلمون', ['سمع الله', 'مع اللهما', 'الله مع']],
            'من قبل' => ['من قبل', 'مِنْ قَبْلِ', 'جاء من قبل هذا', ['امن قبل', 'من قبله', 'قبل من']],
        ];
    }

    public function test_hamza_on_yeh_search_matches_vocalized_ayah_text(): void
    {
        $cases = [
            'المطمئنة' => ['يَا أَيَّتُهَا النَّفْسُ الْمُطْمَئِنَّةُ'],
            'سنقرئك' => ['سَنُقْرِئُكَ فَلَا تَنْسَىٰ'],
            'شاطئ' => ['مِنْ شَاطِئِ الْوَادِ الْأَيْمَنِ'],
            'وأفئدتهم' => ['وَأَفْئِدَتُهُمْ هَوَاءٌ'],
        ];

        foreach ($cases as $query => $titles) {
            $chapterId = $this->addChapter($titles);
            $result = $this->search($query);

            $this->assertSame([$chapterId], array_column($result->items(), 'id'), $query);
        }
    }

    /** @dataProvider legacyHamzaCases */
    public function test_search_matches_legacy_hamza_and_uthmani_hamza_on_line(string $query, string $title, string $searchTitle): void
    {
        $chapterId = $this->addChapter([$title]);
        DB::table('verses')->where('chapter_id', $chapterId)->update(['search_title' => $searchTitle]);
        $this->addChapter(['وَأَفۡـِٔدَتُنَا نَصٌّ غَيْرُ مُطَابِقٍ']);

        $result = $this->search($query);
        $this->assertSame([$chapterId], array_column($result->items(), 'id'));
        $this->assertSame([$title], $this->verseTitles($result));
    }

    public static function legacyHamzaCases(): array
    {
        return [
            'legacy standalone hamza' => ['أفرأيت', 'أَفَرَءَيۡتَ ٱلَّذِي كَفَرَ بِـَٔايَٰتِنَا', 'افرءيت الذي كفر بايتنا'],
            'uthmani hamza on line' => ['وأفئدتهم', 'مُهۡطِعِينَ مُقۡنِعِي رُءُوسِهِمۡ لَا يَرۡتَدُّ إِلَيۡهِمۡ طَرۡفُهُمۡۖ وَأَفۡـِٔدَتُهُمۡ هَوَآءٞ', 'مهطعين مقنعي رءوسهم لا يرتد اليهم طرفهم وافدتهم هواء'],
        ];
    }

    public function test_legacy_hamza_search_keeps_partial_matches_after_complete_word_matches(): void
    {
        $partialId = $this->addChapter(['أَفَرَءَيۡتُم مَّا كُنتُمۡ تَعۡبُدُونَ']);
        DB::table('verses')->where('chapter_id', $partialId)->update(['search_title' => 'افرءيتم ما كنتم تعبدون']);
        $exactId = $this->addChapter(['أَفَرَءَيۡتَ ٱلَّذِي كَفَرَ']);
        DB::table('verses')->where('chapter_id', $exactId)->update(['search_title' => 'افرءيت الذي كفر']);

        $result = $this->search('أفرأيت');

        $this->assertSame([$exactId, $partialId], array_column($result->items(), 'id'));
    }

    public function test_dashboard_keyword_returns_associated_ayah_in_topic_search_after_update(): void
    {
        $this->app->setLocale('en');
        $title = 'كَلَّا لَا تُطِعۡهُ وَٱسۡجُدۡۤ وَٱقۡتَرِب۩';
        $chapterId = $this->addChapter([$title]);
        DB::table('chapters')->where('id', $chapterId)->update(['search_title' => 'العلق']);
        DB::table('chapter_translations')->where('chapter_id', $chapterId)->update(['title' => 'العلق']);
        $verse = Verse::where('chapter_id', $chapterId)->firstOrFail();
        $verse->update(['verse_number' => 19]);
        $titleOnlyChapter = $this->addChapter(['طغى']);

        $this->assertSame([], $this->searchResult('طغى', 1, 'TOPIC')['data']);

        $verse->update(['keyword' => "العلق\r\nطغى"]);

        foreach (['TOPIC', 'KEYWORD'] as $subType) {
            $result = $this->searchResult('طغى', 1, $subType);
            $this->assertSame('true', $result['status']);
            $this->assertInstanceOf(LengthAwarePaginator::class, $result['data']);
            $this->assertSame(1, $result['data']->total());
            $this->assertSame($chapterId, $result['data']->items()[0]['id']);
            $this->assertSame([$title], $this->verseTitles($result['data']));
            $this->assertSame(19, $result['data']->items()[0]['verses'][0]['verse_number']);
        }

        $verseSearch = $this->search('طغى');
        $this->assertSame($titleOnlyChapter, $verseSearch->items()[0]['id']);
        $this->assertSame(['طغى'], $this->verseTitles($verseSearch));
    }

    public function test_topic_search_normalizes_keywords_and_ignores_descriptions(): void
    {
        $chapterId = $this->addChapter(['نص آخر']);
        DB::table('verses')->where('chapter_id', $chapterId)->update(['keyword' => 'رَحْمَة']);
        $descriptionChapterId = $this->addChapter(['نص مختلف']);
        DB::table('verses')->where('chapter_id', $descriptionChapterId)->update(['description' => 'رَحْمَة']);
        $this->addChapter(['نص غير مطابق']);

        $result = $this->searchResult('رحمة', 1, 'TOPIC');

        $this->assertSame('true', $result['status']);
        $this->assertInstanceOf(LengthAwarePaginator::class, $result['data']);
        $this->assertSame([$chapterId], array_column($result['data']->items(), 'id'));
        $this->assertSame([], $this->searchResult('رحمة')['data']);
    }

    public function test_topic_search_excludes_partial_keyword_matches(): void
    {
        for ($index = 0; $index < 6; $index++) {
            $chapterId = $this->addChapter(['نص جزئي']);
            DB::table('verses')->where('chapter_id', $chapterId)->update(['keyword' => 'طغيان']);
        }
        $exactId = $this->addChapter(['نص جزئي', 'كَلَّا لَا تُطِعۡهُ وَٱسۡجُدۡۤ وَٱقۡتَرِب۩']);
        DB::table('verses')->where('chapter_id', $exactId)->where('verse_number', 1)->update(['keyword' => 'طغيان']);
        DB::table('verses')->where('chapter_id', $exactId)->where('verse_number', 2)->update(['keyword' => "اسجد\nطغى"]);

        $firstPage = $this->searchResult('طغى', 1, 'TOPIC')['data'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $firstPage);
        $this->assertSame(1, $firstPage->total());
        $this->assertSame([$exactId], array_column($firstPage->items(), 'id'));
        $this->assertCount(1, $firstPage->items()[0]['verses']);
        $this->assertSame(['كَلَّا لَا تُطِعۡهُ وَٱسۡجُدۡۤ وَٱقۡتَرِب۩'], $this->verseTitles($firstPage));
    }

    public function test_topic_search_excludes_partial_english_keyword_matches(): void
    {
        $partialId = $this->addChapter(['partial verse']);
        DB::table('verses')->where('chapter_id', $partialId)->update(['keyword' => 'enlightenment']);
        $descriptionId = $this->addChapter(['description match']);
        DB::table('verses')->where('chapter_id', $descriptionId)->update(['description' => 'The light']);
        $keywordId = $this->addChapter(['exact keyword']);
        DB::table('verses')->where('chapter_id', $keywordId)->update(['keyword' => 'light']);

        $result = $this->searchResult('light', 1, 'TOPIC')['data'];

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertSame([$keywordId], array_column($result->items(), 'id'));
    }

    public function test_topic_search_matches_complete_keyword_entries_only(): void
    {
        $phraseId = $this->addChapter(['phrase']);
        DB::table('verses')->where('chapter_id', $phraseId)->update(['keyword' => 'رب العالمين']);
        $partialId = $this->addChapter(['partial']);
        DB::table('verses')->where('chapter_id', $partialId)->update(['keyword' => 'ربا']);
        $exactId = $this->addChapter(['exact']);
        DB::table('verses')->where('chapter_id', $exactId)->update(['keyword' => "إيمان\r\nرَبّ"]);

        foreach (['TOPIC', 'KEYWORD'] as $subType) {
            $result = $this->searchResult('رب', 1, $subType)['data'];
            $this->assertSame([$exactId], array_column($result->items(), 'id'));
        }
    }

    public function test_typo_suggestions_are_opt_in_and_do_not_change_results(): void
    {
        $this->addChapter(['بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ']);

        $withoutSuggestions = $this->searchResult('الرحمنن');
        $withSuggestions = $this->searchResult('الرحمنن', 1, 'VERSE', ['include_suggestions' => true]);
        $shortQuery = $this->searchResult('الر', 1, 'VERSE', ['include_suggestions' => true]);
        $this->searchResult('الرحمن');
        $matchingQuery = $this->searchResult('الرَّحْمَٰنِ', 1, 'VERSE', ['include_suggestions' => true]);

        $this->assertArrayNotHasKey('suggestions', $withoutSuggestions);
        $this->assertSame($withoutSuggestions['data'], $withSuggestions['data']);
        $this->assertContains('الرَّحْمَٰنِ', $withSuggestions['suggestions']);
        $this->assertSame([], $shortQuery['suggestions']);
        $this->assertSame([], $matchingQuery['suggestions']);
        $this->assertInstanceOf(LengthAwarePaginator::class, $matchingQuery['data']);
    }

    public function test_exact_search_cache_tracks_direct_verse_changes(): void
    {
        $firstId = $this->addChapter(['الم']);
        $secondId = $this->addChapter(['المص']);
        $this->assertSame([$firstId], array_column($this->search('الم')->items(), 'id'));

        DB::table('verses')->where('chapter_id', $secondId)->update(['search_title' => 'الٓمٓ']);
        $this->assertSame([$firstId, $secondId], array_column($this->search('الم')->items(), 'id'));

        DB::table('verses')->where('chapter_id', $firstId)->delete();
        $this->assertSame([$secondId], array_column($this->search('الم')->items(), 'id'));
    }

    public function test_topic_cache_tracks_direct_verse_changes(): void
    {
        $firstId = $this->addChapter(['نص أول']);
        $secondId = $this->addChapter(['نص ثان']);
        DB::table('verses')->where('chapter_id', $firstId)->update(['keyword' => 'رَحْمَة']);
        $this->assertSame([$firstId], array_column($this->searchResult('رحمة', 1, 'TOPIC')['data']->items(), 'id'));

        DB::table('verses')->where('chapter_id', $secondId)->update(['keyword' => 'رَحْمَة']);
        $this->assertSame([$firstId, $secondId], array_column($this->searchResult('رحمة', 1, 'TOPIC')['data']->items(), 'id'));

        DB::table('verses')->where('chapter_id', $firstId)->update(['status' => 0]);
        $this->assertSame([$secondId], array_column($this->searchResult('رحمة', 1, 'TOPIC')['data']->items(), 'id'));
    }

    public function test_suggestion_cache_tracks_direct_translation_and_chapter_changes(): void
    {
        $chapterId = $this->addChapter(['الرَّحْمَٰنِ']);
        $options = ['include_suggestions' => true];
        $this->assertSame(['الرَّحْمَٰنِ'], $this->searchResult('الرحمنن', 1, 'VERSE', $options)['suggestions']);

        DB::table('verse_translations')->update(['title' => 'الرحمن']);
        $this->assertSame(['الرحمن'], $this->searchResult('الرحمنن', 1, 'VERSE', $options)['suggestions']);

        DB::table('chapters')->where('id', $chapterId)->update(['status' => 0]);
        $this->assertSame([], $this->searchResult('الرحمنن', 1, 'VERSE', $options)['suggestions']);
    }

    private function addChapter(array $titles): int
    {
        $chapterId = DB::table('chapters')->insertGetId(['search_title' => 'سورة اختبار']);
        DB::table('chapter_translations')->insert([
            'chapter_id' => $chapterId,
            'locale' => 'ar',
            'title' => 'سورة اختبار',
        ]);
        foreach ($titles as $index => $title) {
            $verseId = DB::table('verses')->insertGetId([
                'chapter_id' => $chapterId,
                'verse_number' => $index + 1,
                'search_title' => $title,
            ]);
            DB::table('verse_translations')->insert([
                'verse_id' => $verseId,
                'locale' => 'ar',
                'title' => $title,
            ]);
        }

        return $chapterId;
    }

    private function searchResult(string $query, int $page = 1, string $subType = 'VERSE', array $options = []): array
    {
        $request = Request::create('/api/search', 'POST', array_merge([
            'type' => 'QURAN',
            'sub_type' => $subType,
            'keyword' => $query,
            'page' => $page,
        ], $options));
        $this->app->instance('request', $request);

        return $this->app->make(CommonSearchService::class)->search($request);
    }

    private function search(string $query, int $page = 1): LengthAwarePaginator
    {
        $result = $this->searchResult($query, $page);
        $this->assertSame('true', $result['status'], (string) $result['message']);
        $this->assertInstanceOf(LengthAwarePaginator::class, $result['data']);

        return $result['data'];
    }

    private function verseTitles(LengthAwarePaginator $result): array
    {
        return collect($result->items())->flatMap(function (array $chapter) {
            $verses = $chapter['verses']['data'] ?? $chapter['verses'];

            return array_column($verses, 'ar_title');
        })->all();
    }
}
