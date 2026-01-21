<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get videos list.
     */
    public function test_user_can_get_videos()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/videos', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get videos with pagination.
     */
    public function test_videos_support_pagination()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/videos', [
            'page' => 1,
            'per_page' => 10,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get videos with category filter.
     */
    public function test_videos_can_filter_by_category()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/videos', [
            'category_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test search videos.
     */
    public function test_user_can_search_videos()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/videos', [
            'search' => 'islamic',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test videos requires authentication.
     */
    public function test_videos_require_authentication()
    {
        $response = $this->postJson('/api/videos', []);

        $response->assertStatus(401);
    }
}
