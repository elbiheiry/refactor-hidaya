<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class QuranTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get chapters list.
     */
    public function test_user_can_get_chapters_list()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/chapters', $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get reciter chapters.
     */
    public function test_user_can_get_reciter_chapters()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reciter_chapter', [
            'reciter_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get verses for a chapter.
     */
    public function test_user_can_get_verses()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/verses', [
            'chapter_id' => 1,
            'reciter_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get interactive verses.
     */
    public function test_user_can_get_interactive_verses()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/interactive-verses', [
            'chapter_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test toggle verse favourite.
     */
    public function test_user_can_toggle_verse_favourite()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reciter-verse-favourite', [
            'verse_id' => 1,
            'is_favourite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get favourite verses list.
     */
    public function test_user_can_get_favourite_verses()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/reciter-verse-favourite-list', $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test toggle chapter favourite.
     */
    public function test_user_can_toggle_chapter_favourite()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reciter_chapter_favourite', [
            'chapter_id' => 1,
            'is_favourite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get favourite chapters list.
     */
    public function test_user_can_get_favourite_chapters()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/reciter-chapter-favourite-list', $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test update user stage.
     */
    public function test_user_can_update_stage()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/update-stage', [
            'chapter_id' => 1,
            'verse_number' => 10,
            'stage' => 'completed',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test save pronunciation accuracy.
     */
    public function test_user_can_save_accuracy()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/save-accuracy', [
            'chapter_id' => 1,
            'verse_id' => 1,
            'accuracy' => 95.5,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test search audio (Shazam).
     */
    public function test_user_can_search_audio()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/search-shazam', [
            'audio_data' => 'base64_encoded_audio_data',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test generate verse numbers.
     */
    public function test_user_can_generate_verse_numbers()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/generate-verse-number', [
            'chapter_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
