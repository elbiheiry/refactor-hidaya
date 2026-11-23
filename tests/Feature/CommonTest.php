<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Modules\Quran\Entities\Chapter;
use Modules\Quran\Entities\Verse;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CommonTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get page content by slug.
     */
    public function test_user_can_get_page_by_slug()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/pages/about-us', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get FAQ list.
     */
    public function test_user_can_get_faq_list()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/faq', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test submit contact form.
     */
    public function test_user_can_submit_contact_form()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/contact-us', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'subject' => 'Test Subject',
            'message' => 'This is a test message',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get app settings.
     */
    public function test_user_can_get_app_settings()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/settings', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get videos list.
     */
    public function test_user_can_get_videos()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/videos', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get reciters list.
     */
    public function test_user_can_get_reciters()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reciters', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get chapter reciters.
     */
    public function test_user_can_get_chapter_reciters()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/chapter-reciters', [
            'chapter_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test follow/unfollow reciter.
     */
    public function test_user_can_follow_reciter()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reciter-follower', [
            'reciter_id' => 1,
            'action' => 'follow',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get followed reciters list.
     */
    public function test_user_can_get_followed_reciters()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/reciter-follower-list', $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test add bookmark.
     */
    public function test_user_can_add_bookmark()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/bookmark', [
            'type' => 'verse',
            'reference_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test remove bookmark.
     */
    public function test_user_can_remove_bookmark()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/bookmark', [
            'type' => 'verse',
            'reference_id' => 1,
            'action' => 'remove',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test global search.
     */
    public function test_user_can_perform_global_search()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/search', [
            'query' => 'test search',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test contact form requires all fields.
     */
    public function test_contact_form_requires_all_fields()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/contact-us', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test search requires query.
     */
    public function test_search_requires_query()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/search', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test Quran VERSE search returns only exact phrase matches for Arabic keywords.
     */
    public function test_quran_verse_search_returns_only_exact_arabic_phrase_matches()
    {
        Cache::flush();

        $chapter = Chapter::create([
            'image' => 'chapter/test.jpg',
            'for_kids' => 0,
            'status' => 1,
            'search_title' => 'البقرة',
        ]);
        $chapter->translateOrNew('ar')->title = 'البقرة';
        $chapter->translateOrNew('en')->title = 'Al-Baqara';
        $chapter->save();

        $exactTitle = 'لا اله الا هو الرحمن الرحيم';
        $nonExactTitle = 'لا الهدي في الطريق';

        $exactVerse = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 1,
            'status' => 1,
            'search_title' => $exactTitle,
            'keyword' => '',
            'description' => '',
        ]);
        $exactVerse->translateOrNew('ar')->title = $exactTitle;
        $exactVerse->save();

        $nonExactVerse = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 2,
            'status' => 1,
            'search_title' => $nonExactTitle,
            'keyword' => '',
            'description' => '',
        ]);
        $nonExactVerse->translateOrNew('ar')->title = $nonExactTitle;
        $nonExactVerse->save();

        $response = $this->postJson('/api/search', [
            'keyword' => 'لا اله',
            'sub_type' => 'VERSE',
            'page' => 1,
            'type' => 'QURAN',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'true');

        $chapters = $response->json('data.data') ?? [];
        $returnedVerseTitles = [];

        foreach ($chapters as $chapterItem) {
            $versesPayload = $chapterItem['verses'] ?? [];
            $verses = $versesPayload['data'] ?? $versesPayload;

            foreach ($verses as $verse) {
                $returnedVerseTitles[] = $verse['ar_title'] ?? $verse['verse_title'] ?? '';
            }
        }

        $this->assertContains($exactTitle, $returnedVerseTitles);
        $this->assertNotContains($nonExactTitle, $returnedVerseTitles);
    }

    /**
     * Test Quran verse search matches words containing hamza on yeh.
     */
    public function test_quran_verse_search_matches_hamza_on_yeh_queries()
    {
        Cache::flush();
        $this->authenticateUser();

        $chapter = Chapter::create([
            'image' => 'chapter/hamza-search.jpg',
            'for_kids' => 0,
            'status' => 1,
            'search_title' => 'اختبار الهمزة',
        ]);
        $chapter->translateOrNew('ar')->title = 'اختبار الهمزة';
        $chapter->save();

        $cases = [
            ['query' => 'المطمئنة', 'title' => 'الْمُطْمَئِنَّةُ'],
            ['query' => 'أفرأيت', 'title' => 'أَفَرَأَيْتَ'],
            ['query' => 'مؤصدة', 'title' => 'مُؤْصَدَةٌ'],
            ['query' => 'سنقرئك', 'title' => 'سَنُقْرِئُكَ'],
            ['query' => 'أإله', 'title' => 'أَإِلَهٌ'],
            ['query' => 'االه', 'title' => 'االه'],
        ];
        $verseIds = [];

        foreach ($cases as $index => $case) {
            $verse = Verse::create([
                'chapter_id' => $chapter->id,
                'verse_number' => $index + 1,
                'status' => 1,
                'search_title' => normalizedArabic($case['title']),
                'keyword' => '',
                'description' => '',
            ]);
            $verse->translateOrNew('ar')->title = $case['title'];
            $verse->save();
            $verseIds[$case['query']] = $verse->id;
        }

        foreach ($verseIds as $query => $expectedVerseId) {
            $response = $this->postJson('/api/search', [
                'keyword' => $query,
                'sub_type' => 'VERSE',
                'page' => 1,
                'type' => 'QURAN',
            ], $this->getAuthHeaders());

            $response->assertStatus(200);
            $returnedVerseIds = [];
            foreach ($response->json('data.data') ?? [] as $chapterItem) {
                $versesPayload = $chapterItem['verses'] ?? [];
                foreach ($versesPayload['data'] ?? $versesPayload as $verse) {
                    $returnedVerseIds[] = $verse['id'];
                }
            }

            $this->assertContains($expectedVerseId, $returnedVerseIds, "Search did not return the expected verse for [{$query}].");
        }
    }

    /**
     * Test Quran chapter search returns a chapter matched by a partial title.
     */
    public function test_quran_chapter_search_returns_partial_title_match()
    {
        Cache::flush();

        $matchingChapter = Chapter::create([
            'image' => 'chapter/muhammad.jpg',
            'for_kids' => 0,
            'status' => 1,
            'search_title' => 'محمد',
        ]);
        $matchingChapter->translateOrNew('ar')->title = 'محمد';
        $matchingChapter->translateOrNew('en')->title = 'Muhammad';
        $matchingChapter->save();

        $otherChapter = Chapter::create([
            'image' => 'chapter/fatiha.jpg',
            'for_kids' => 0,
            'status' => 1,
            'search_title' => 'الفاتحة',
        ]);
        $otherChapter->translateOrNew('ar')->title = 'الفاتحة';
        $otherChapter->save();

        $response = $this->postJson('/api/search', [
            'keyword' => 'مح',
            'sub_type' => 'CHAPTER',
            'page' => 1,
            'type' => 'QURAN',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'true');
        $response->assertJsonPath('data.data.0.id', $matchingChapter->id);
        $response->assertJsonCount(1, 'data.data');
    }

    /**
     * Test Quran topic search uses keyword and description, not verse titles.
     */
    public function test_quran_topic_search_matches_keyword_and_description_only()
    {
        Cache::flush();
        $this->authenticateUser();

        $searchTopic = function (string $keyword) {
            return $this->postJson('/api/search', [
                'keyword' => $keyword,
                'sub_type' => 'TOPIC',
                'page' => 1,
                'type' => 'QURAN',
            ], $this->getAuthHeaders());
        };

        $searchTopic('topicmarker')->assertJsonPath('data', []);

        $chapter = Chapter::create([
            'image' => 'chapter/topic-search.jpg',
            'for_kids' => 0,
            'status' => 1,
            'search_title' => 'test chapter',
        ]);
        $chapter->translateOrNew('en')->title = 'Test chapter';
        $chapter->save();

        $keywordMatch = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 1,
            'status' => 1,
            'search_title' => 'unrelated verse text',
            'keyword' => 'topicmarker',
            'description' => '',
        ]);
        $keywordMatch->translateOrNew('en')->title = 'Unrelated verse text';
        $keywordMatch->save();

        $descriptionMatch = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 2,
            'status' => 1,
            'search_title' => 'another unrelated verse',
            'keyword' => '',
            'description' => 'topicmarker details',
        ]);
        $descriptionMatch->translateOrNew('en')->title = 'Another unrelated verse';
        $descriptionMatch->save();

        $titleOnlyMatch = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 3,
            'status' => 1,
            'search_title' => 'topicmarker in title',
            'keyword' => '',
            'description' => '',
        ]);
        $titleOnlyMatch->translateOrNew('en')->title = 'topicmarker in title';
        $titleOnlyMatch->save();

        $arabicKeywordMatch = Verse::create([
            'chapter_id' => $chapter->id,
            'verse_number' => 4,
            'status' => 1,
            'search_title' => 'نص آية مختلف',
            'keyword' => "بشرى\r\nالنصر\r\nصفات الله",
            'description' => '',
        ]);
        $arabicKeywordMatch->translateOrNew('ar')->title = 'نص آية مختلف';
        $arabicKeywordMatch->save();

        $response = $searchTopic('topicmarker');

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'true');

        $chapters = $response->json('data.data') ?? [];
        $returnedVerseIds = [];
        foreach ($chapters as $chapterItem) {
            $versesPayload = $chapterItem['verses'] ?? [];
            $verses = $versesPayload['data'] ?? $versesPayload;
            foreach ($verses as $verse) {
                $returnedVerseIds[] = $verse['id'];
            }
        }

        $this->assertContains($keywordMatch->id, $returnedVerseIds);
        $this->assertContains($descriptionMatch->id, $returnedVerseIds);
        $this->assertNotContains($titleOnlyMatch->id, $returnedVerseIds);

        $arabicResponse = $searchTopic('"بشرى"');
        $arabicResponse->assertStatus(200);
        $arabicVerseIds = [];
        foreach ($arabicResponse->json('data.data') ?? [] as $chapterItem) {
            $versesPayload = $chapterItem['verses'] ?? [];
            foreach ($versesPayload['data'] ?? $versesPayload as $verse) {
                $arabicVerseIds[] = $verse['id'];
            }
        }

        $this->assertContains($arabicKeywordMatch->id, $arabicVerseIds);

        $searchTopic('updatedtopicmarker')->assertJsonPath('data', []);
        $keywordMatch->update(['keyword' => 'updatedtopicmarker']);

        $updatedResponse = $searchTopic('updatedtopicmarker');
        $updatedResponse->assertStatus(200);
        $updatedVerseIds = [];
        foreach ($updatedResponse->json('data.data') ?? [] as $chapterItem) {
            $versesPayload = $chapterItem['verses'] ?? [];
            foreach ($versesPayload['data'] ?? $versesPayload as $verse) {
                $updatedVerseIds[] = $verse['id'];
            }
        }

        $this->assertContains($keywordMatch->id, $updatedVerseIds);
    }
}
