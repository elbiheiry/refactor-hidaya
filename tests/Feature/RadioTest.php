<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class RadioTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test add radio stream.
     */
    public function test_user_can_add_radio_stream()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/radio/add-stream', [
            'name' => 'Test Radio Stream',
            'url' => 'https://example.com/radio/stream',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get radio streams.
     */
    public function test_user_can_get_radio_streams()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/radio/get-stream', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get radio station details.
     */
    public function test_user_can_get_station_details()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/radio/station-detail', [
            'station_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get playlist songs.
     */
    public function test_user_can_get_playlist_songs()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/radio/playlist-songs', [
            'playlist_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get active timeslot.
     */
    public function test_user_can_get_active_timeslot()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/radio/active-timeslot', $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test add stream requires authentication.
     */
    public function test_add_radio_stream_requires_authentication()
    {
        $response = $this->postJson('/api/radio/add-stream', [
            'name' => 'Test Radio',
            'url' => 'https://example.com/stream',
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test get radio channels list.
     */
    public function test_user_can_get_radio_channels()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/radio-channels', $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
