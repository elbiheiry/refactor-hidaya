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

    public function test_short_queries_return_only_complete_normalized_ayah_matches(): void
    {
        foreach (['ن', 'طه', 'الم', 'الر'] as $query) {
            $this->addChapter([$query . 'ص', 'قبل ' . $query . ' بعد']);
            $exactChapter = $this->addChapter([$query, $query . 'ص']);
            $result = $this->search($query);

            $this->assertSame(1, $result->total(), $query);
            $this->assertSame($exactChapter, $result->items()[0]['id'], $query);
            $this->assertSame([$query], $this->verseTitles($result), $query);
        }
    }

    public function test_short_queries_keep_exact_matches_across_pages_and_normalize_marks(): void
    {
        $this->addChapter(['المص', 'الم في نص']);
        $expectedChapterIds = [];
        for ($index = 0; $index < 6; $index++) {
            $expectedChapterIds[] = $this->addChapter(['الٓمٓ']);
        }

        $firstPage = $this->search('الٓمٓ');
        $secondPage = $this->search('الم', 2);

        $this->assertSame(6, $firstPage->total());
        $this->assertSame(array_slice($expectedChapterIds, 0, 5), array_column($firstPage->items(), 'id'));
        $this->assertSame(array_slice($expectedChapterIds, 5), array_column($secondPage->items(), 'id'));
        $this->assertSame(array_fill(0, 5, 'الٓمٓ'), $this->verseTitles($firstPage));
        $this->assertSame(['الٓمٓ'], $this->verseTitles($secondPage));
    }

    public function test_short_query_without_an_exact_ayah_returns_no_results(): void
    {
        $this->addChapter(['المص', 'الم في نص', 'الر تلك ايات الكتاب']);

        foreach (['الم', 'الر'] as $query) {
            $result = $this->searchResult($query);

            $this->assertSame('true', $result['status']);
            $this->assertSame([], $result['data'], $query);
        }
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

    private function searchResult(string $query, int $page = 1, string $subType = 'VERSE'): array
    {
        $request = Request::create('/api/search', 'POST', [
            'type' => 'QURAN',
            'sub_type' => $subType,
            'keyword' => $query,
            'page' => $page,
        ]);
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
