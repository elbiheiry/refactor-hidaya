<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class LocationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get countries list.
     */
    public function test_user_can_get_countries()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/country', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get regions by country.
     */
    public function test_user_can_get_regions()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/region', [
            'country_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get cities by region.
     */
    public function test_user_can_get_cities()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/city', [
            'region_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get regions requires country_id.
     */
    public function test_get_regions_requires_country_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/region', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test get cities requires region_id.
     */
    public function test_get_cities_requires_region_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/city', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test countries list supports search.
     */
    public function test_countries_support_search()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/country', [
            'search' => 'United',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
