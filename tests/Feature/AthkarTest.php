<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AthkarTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get Athkar categories.
     */
    public function test_user_can_get_athkar_categories()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/athkar-category', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get Athkar subcategories.
     */
    public function test_user_can_get_athkar_subcategories()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/athkar-sub-category', [
            'category_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test toggle Athkar favourite.
     */
    public function test_user_can_toggle_athkar_favourite()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/athkar-subcategory-favourite', [
            'subcategory_id' => 1,
            'is_favourite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get favourite Athkar list.
     */
    public function test_user_can_get_favourite_athkar()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/athkar-subcategory-favourite-list', $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test Athkar category with pagination.
     */
    public function test_athkar_categories_support_pagination()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/athkar-category', [
            'page' => 1,
            'per_page' => 10,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test Athkar category with language filter.
     */
    public function test_athkar_categories_can_filter_by_language()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/athkar-category', [
            'language' => 'ar',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
