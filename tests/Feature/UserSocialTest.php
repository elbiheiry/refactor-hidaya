<?php

namespace Tests\Feature;

use Tests\TestCase;
use Modules\User\Entities\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class UserSocialTest extends TestCase
{
    use RefreshDatabase;

    protected $friendUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authenticateUser();

        $this->friendUser = User::create([
            'name' => 'Friend User',
            'username' => 'frienduser_' . uniqid(),
            'email' => 'friend' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
            'status' => 1,
            'is_deleted' => 0,
        ]);
    }

    /**
     * Test add friend.
     */
    public function test_user_can_send_friend_request()
    {
        $response = $this->postJson('/api/add-friend', [
            'friend_id' => $this->friendUser->id,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test accept friend request.
     */
    public function test_user_can_accept_friend_request()
    {
        // First send friend request
        $this->postJson('/api/add-friend', [
            'friend_id' => $this->friendUser->id,
        ], $this->getAuthHeaders());

        $response = $this->postJson('/api/friend-request-accept-decline', [
            'friend_id' => $this->testUser->id,
            'status' => 'accept',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test decline friend request.
     */
    public function test_user_can_decline_friend_request()
    {
        $response = $this->postJson('/api/friend-request-accept-decline', [
            'friend_id' => $this->friendUser->id,
            'status' => 'decline',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get friends list.
     */
    public function test_user_can_get_friends_list()
    {
        $response = $this->postJson('/api/my-friends', [], $this->getAuthHeaders());

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'message',
        ]);
    }

    /**
     * Test block user.
     */
    public function test_user_can_block_another_user()
    {
        $response = $this->postJson('/api/user_block', [
            'blocked_user_id' => $this->friendUser->id,
            'action' => 'block',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test unblock user.
     */
    public function test_user_can_unblock_user()
    {
        // First block the user
        $this->postJson('/api/user_block', [
            'blocked_user_id' => $this->friendUser->id,
            'action' => 'block',
        ], $this->getAuthHeaders());

        $response = $this->postJson('/api/user_block', [
            'blocked_user_id' => $this->friendUser->id,
            'action' => 'unblock',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test check user block status.
     */
    public function test_user_can_check_block_status()
    {
        $response = $this->postJson('/api/check_user_block', [
            'blocked_user_id' => $this->friendUser->id,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test get blocked users list.
     */
    public function test_user_can_get_blocked_users()
    {
        $response = $this->postJson('/api/blocked-users', [], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test report user.
     */
    public function test_user_can_report_another_user()
    {
        $response = $this->postJson('/api/user-report', [
            'reported_user_id' => $this->friendUser->id,
            'reason' => 'Inappropriate behavior',
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test make user favorite.
     */
    public function test_user_can_mark_friend_as_favorite()
    {
        $response = $this->postJson('/api/make-favorite', [
            'friend_id' => $this->friendUser->id,
            'is_favorite' => 1,
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }

    /**
     * Test sync contacts.
     */
    public function test_user_can_sync_contacts()
    {
        $contacts = [
            [
                'phone_number' => '1234567890',
                'name' => 'Contact 1',
            ],
            [
                'phone_number' => '9876543210',
                'name' => 'Contact 2',
            ],
        ];

        $response = $this->postJson('/api/sync-contacts', [
            'contacts' => json_encode($contacts),
        ], $this->getAuthHeaders());

        $response->assertStatus(200);
    }
}
