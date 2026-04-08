<?php

namespace Tests\Feature;

use Tests\TestCase;
use Modules\User\Entities\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ReelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test get reels list.
     */
    public function test_user_can_get_reels_list()
    {
        $this->authenticateUser();

        $response = $this->getJson('/api/reels/list', $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test get reel details.
     */
    public function test_user_can_get_reel_details()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/details', [
            'reel_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test add new reel.
     */
    public function test_user_can_add_reel()
    {
        $this->authenticateUser();
        Storage::fake(config('filesystems.default'));

        $response = $this->post('/api/add-reel', [
            'description' => 'Test Description',
            'video' => UploadedFile::fake()->create('test-reel.mp4', 1024, 'video/mp4'),
        ], $this->getAuthHeaders());

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'true',
                'message' => trans('api_common.reels.add_success'),
            ]);
    }

    /**
     * Test delete reel.
     */
    public function test_user_can_delete_own_reel()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/delete', [
            'reel_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test like reel.
     */
    public function test_user_can_like_reel()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/like-dislike', [
            'reel_id' => 1,
            'action' => 'like',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test unlike reel.
     */
    public function test_user_can_unlike_reel()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/like-dislike', [
            'reel_id' => 1,
            'action' => 'unlike',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test add comment to reel.
     */
    public function test_user_can_add_comment_to_reel()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/comment/add', [
            'reel_id' => 1,
            'comment' => 'Great reel!',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get comments list.
     */
    public function test_user_can_get_reel_comments()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/comment/list', [
            'reel_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test delete comment.
     */
    public function test_user_can_delete_own_comment()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/comment/delete', [
            'comment_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test record reel view.
     */
    public function test_user_can_record_reel_view()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/view', [
            'reel_id' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test report reel.
     */
    public function test_user_can_report_reel()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/report', [
            'reel_id' => 1,
            'reason' => 'Inappropriate content',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test report comment.
     */
    public function test_user_can_report_comment()
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/reels/comment/report', [
            'comment_id' => 1,
            'reason' => 'Spam',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
