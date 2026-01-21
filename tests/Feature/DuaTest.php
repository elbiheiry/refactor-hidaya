<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DuaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get Dua categories.
     */
    public function test_user_can_get_dua_categories()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/dua-category', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get Dua subcategories.
     */
    public function test_user_can_get_dua_subcategories()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/dua-sub-category', [
            'category_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test toggle Dua favourite.
     */
    public function test_user_can_toggle_dua_favourite()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/dua-subcategory-favourite', [
            'subcategory_id' => 1,
            'is_favourite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get favourite Dua list.
     */
    public function test_user_can_get_favourite_duas()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/dua-subcategory-favourite-list', $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test Dua category with search.
     */
    public function test_user_can_search_dua_categories()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/dua-category', [
            'search' => 'morning',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test Dua subcategory without category id fails.
     */
    public function test_dua_subcategory_requires_category_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/dua-sub-category', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }
}
