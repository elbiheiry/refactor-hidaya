<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class MusicTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get music albums.
     */
    public function test_user_can_get_music_albums()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/music-album', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get songs from album.
     */
    public function test_user_can_get_songs_from_album()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/songs', [
            'album_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test toggle song favourite.
     */
    public function test_user_can_toggle_song_favourite()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/song-favourite', [
            'song_id' => 1,
            'is_favourite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test music albums with pagination.
     */
    public function test_music_albums_support_pagination()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/music-album', [
            'page' => 1,
            'per_page' => 15,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get songs requires album_id.
     */
    public function test_get_songs_requires_album_id()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/songs', [], $this->getAuthHeaders());

        $response->assertStatus(422);
    }

    /**
     * Test music album search.
     */
    public function test_user_can_search_music_albums()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/music-album', [
            'search' => 'nasheed',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
