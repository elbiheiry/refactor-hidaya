<?php

namespace Tests\Feature;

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
}
